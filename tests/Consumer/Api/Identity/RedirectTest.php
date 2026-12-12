<?php
/*
 * Fusio - Self-Hosted API Management for Builders.
 * For the current version and information visit <https://www.fusio-project.org/>
 *
 * Copyright (c) Christoph Kappestein <christoph.kappestein@gmail.com>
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

namespace Fusio\Impl\Tests\Consumer\Api\Identity;

use Fusio\Impl\Tests\Authorization;
use Fusio\Impl\Tests\DbTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PSX\Uri\Url;

/**
 * RedirectTest
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class RedirectTest extends DbTestCase
{
    public function testGet(): void
    {
        $response = $this->sendRequest('/consumer/identity/1/redirect', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ]);

        $body = (string) $response->getBody();

        $url = Url::parse($response->getHeader('Location'));
        $parameters = $url->getParameters();

        $this->assertEquals(302, $response->getStatusCode(), $body);
        $this->assertEquals('code', $parameters['response_type']);
        $this->assertEquals('facebook-key', $parameters['client_id']);
        $this->assertNotEmpty($parameters['state']);
        $this->assertEquals('http://127.0.0.1/consumer/identity/1/exchange', $parameters['redirect_uri']);
    }

    public function testGetRedirect(): void
    {
        $response = $this->sendRequest('/consumer/identity/1/redirect?redirect_uri=' . urlencode('http://127.0.0.1/callback'), 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ]);

        $body = (string) $response->getBody();

        $this->assertEquals(302, $response->getStatusCode(), $body);

        $url = Url::parse($response->getHeader('Location'));
        $parameters = $url->getParameters();

        $this->assertEquals('code', $parameters['response_type']);
        $this->assertEquals('facebook-key', $parameters['client_id']);
        $this->assertNotEmpty($parameters['state']);
        $this->assertEquals('http://127.0.0.1/consumer/identity/1/exchange', $parameters['redirect_uri']);
    }

    #[DataProvider('invalidRedirectUriProvider')]
    public function testGetRedirectInvalid(string $redirectUri): void
    {
        $response = $this->sendRequest('/consumer/identity/1/redirect?redirect_uri=' . urlencode($redirectUri), 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ]);

        $body = (string) $response->getBody();

        $this->assertEquals(400, $response->getStatusCode(), $body);
    }

    /**
     * @return list<array{string}>
     */
    public static function invalidRedirectUriProvider(): array
    {
        return [
            ['http://evil.example/callback'],
            ['http://evil.example\\@127.0.0.1/callback'],
            ['http://evil.example@127.0.0.1/callback'],
            ['javascript://127.0.0.1/%0aalert(1)'],
        ];
    }

    public function testPost(): void
    {
        $response = $this->sendRequest('/consumer/identity/1/redirect', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ], json_encode([
            'foo' => 'bar',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(404, $response->getStatusCode(), $body);
    }

    public function testPut(): void
    {
        $response = $this->sendRequest('/consumer/identity', 'PUT', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ], json_encode([
            'foo' => 'bar',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(404, $response->getStatusCode(), $body);
    }

    public function testDelete(): void
    {
        $response = $this->sendRequest('/consumer/identity/1/redirect', 'DELETE', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ], json_encode([
            'foo' => 'bar',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(404, $response->getStatusCode(), $body);
    }
}
