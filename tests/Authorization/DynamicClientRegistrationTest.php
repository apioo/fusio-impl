<?php
/*
 * Fusio - Self-Hosted API Management for Builders.
 * For the current version and information visit <https://www.fusio-project.org/>
 *
 * Copyright (c) Christoph Kappestein
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace Fusio\Impl\Tests\Authorization;

use Fusio\Impl\Tests\DbTestCase;
use PSX\Json\Parser;

/**
 * Tests the flow which an MCP client uses: dynamic client registration and authorization code with PKCE
 */
class DynamicClientRegistrationTest extends DbTestCase
{
    private const VERIFIER = 'dBjftJeZ4CVP-mB92K27uhbUJU1ozGw9DLdGnOSgzHUYr8zGMbx';
    private const REDIRECT_URI = 'http://127.0.0.1:53682/callback';

    public function testFlow(): void
    {
        $clientId = $this->registerClient();

        // the port of a loopback redirect uri can differ from the registered one
        $redirectUri = 'http://127.0.0.1:61000/callback';
        $code = $this->authorize($clientId, $redirectUri);

        $token = $this->requestToken([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'code_verifier' => self::VERIFIER,
        ], 200);

        $this->assertArrayHasKey('access_token', $token);
        $this->assertArrayHasKey('refresh_token', $token);

        // the code can only be used once
        $this->requestToken([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'code_verifier' => self::VERIFIER,
        ], 401);

        $response = $this->sendMcp('Bearer ' . $token['access_token']);
        $this->assertEquals(200, $response->getStatusCode(), (string) $response->getBody());

        $refreshed = $this->requestToken([
            'grant_type' => 'refresh_token',
            'refresh_token' => $token['refresh_token'],
            'client_id' => $clientId,
        ], 200);

        $this->assertNotEquals($token['refresh_token'], $refreshed['refresh_token']);
    }

    public function testWrongVerifier(): void
    {
        $clientId = $this->registerClient();
        $code = $this->authorize($clientId, self::REDIRECT_URI);

        $data = $this->requestToken([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => $clientId,
            'redirect_uri' => self::REDIRECT_URI,
            'code_verifier' => str_repeat('a', 43),
        ], 400);

        $this->assertEquals('invalid_grant', $data['error']);
    }

    public function testUnregisteredRedirectUri(): void
    {
        $response = $this->sendAuthorize($this->registerClient(), 'https://attacker.example/callback');

        $this->assertEquals(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertStringContainsString('Redirect uri is not registered', (string) $response->getBody());
    }

    public function testRegisterInvalidRedirectUri(): void
    {
        $response = $this->sendRequest('/authorization/register', 'POST', [
            'User-Agent' => 'Fusio TestCase',
            'Content-Type' => 'application/json',
        ], (string) json_encode(['redirect_uris' => ['http://attacker.example/callback']]));

        $this->assertEquals(400, $response->getStatusCode(), (string) $response->getBody());
    }

    public function testMcpWithoutToken(): void
    {
        $response = $this->sendMcp(null);

        $this->assertEquals(401, $response->getStatusCode(), (string) $response->getBody());
        $this->assertStringContainsString('/.well-known/oauth-protected-resource/mcp', $response->getHeader('WWW-Authenticate'));
    }

    private function registerClient(): string
    {
        $response = $this->sendRequest('/authorization/register', 'POST', [
            'User-Agent' => 'Fusio TestCase',
            'Content-Type' => 'application/json',
        ], (string) json_encode([
            'client_name' => 'Test MCP Client',
            'redirect_uris' => [self::REDIRECT_URI],
        ]));

        $body = (string) $response->getBody();
        $this->assertEquals(201, $response->getStatusCode(), $body);

        return Parser::decode($body, true)['client_id'];
    }

    private function sendAuthorize(string $clientId, string $redirectUri): \PSX\Http\ResponseInterface
    {
        $scopeId = $this->connection->fetchOne('SELECT id FROM fusio_scope WHERE name = :name AND tenant_id IS NULL', ['name' => 'authorization']);

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'state' => 'foobar',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', self::VERIFIER, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]);

        return $this->sendRequest('/authorization/authorize?' . $query, 'POST', [
            'User-Agent' => 'Fusio TestCase',
            'Content-Type' => 'application/x-www-form-urlencoded',
        ], http_build_query([
            'username' => 'Developer',
            'password' => 'qf2vX10Ec3wFZHx0K1eL',
            'scope_' . $scopeId => 'on',
            'allow' => 'Allow',
        ]));
    }

    private function authorize(string $clientId, string $redirectUri): string
    {
        $response = $this->sendAuthorize($clientId, $redirectUri);
        $this->assertEquals(302, $response->getStatusCode(), (string) $response->getBody());

        parse_str((string) parse_url($response->getHeader('Location'), PHP_URL_QUERY), $query);
        $this->assertEquals('foobar', $query['state'] ?? null);

        return (string) ($query['code'] ?? '');
    }

    /**
     * @param array<string, string> $parameters
     * @return array<string, mixed>
     */
    private function requestToken(array $parameters, int $expectStatusCode): array
    {
        $response = $this->sendRequest('/authorization/token', 'POST', [
            'User-Agent' => 'Fusio TestCase',
            'Content-Type' => 'application/x-www-form-urlencoded',
        ], http_build_query($parameters));

        $body = (string) $response->getBody();
        $this->assertEquals($expectStatusCode, $response->getStatusCode(), $body);

        return Parser::decode($body, true);
    }

    private function sendMcp(?string $authorization): \PSX\Http\ResponseInterface
    {
        $headers = [
            'Host' => '127.0.0.1',
            'User-Agent' => 'Fusio TestCase',
            'Content-Type' => 'application/json',
            'Accept' => 'application/json, text/event-stream',
        ];

        if ($authorization !== null) {
            $headers['Authorization'] = $authorization;
        }

        return $this->sendRequest('/mcp', 'POST', $headers, (string) json_encode([
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [
                'protocolVersion' => '2025-06-18',
                'capabilities' => new \stdClass(),
                'clientInfo' => ['name' => 'test', 'version' => '1.0'],
            ],
        ]));
    }
}
