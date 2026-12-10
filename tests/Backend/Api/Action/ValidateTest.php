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

namespace Fusio\Impl\Tests\Backend\Api\Action;

use Fusio\Adapter\Sql\Action\SqlSelectAll;
use Fusio\Adapter\Worker\Action\WorkerPHPLocal;
use Fusio\Engine\Inflection\ClassName;
use Fusio\Impl\Tests\Authorization;
use Fusio\Impl\Tests\DbTestCase;
use Fusio\Impl\Tests\Fixture;
use Fusio\Impl\Tests\Normalizer;
use PSX\Http\ResponseInterface;
use PSX\Json\Parser;

/**
 * ValidateTest
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class ValidateTest extends DbTestCase
{
    public function testPost(): void
    {
        $response = $this->sendValidate(WorkerPHPLocal::class, ['code' => $this->getCode("\$connector->getConnection('System');")]);

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<'JSON'
{
    "kind": "[kind]",
    "success": true,
    "message": "Action config is valid"
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testPostNotValidatable(): void
    {
        $response = $this->sendValidate(SqlSelectAll::class, ['connection' => 'System', 'table' => 'app_news']);

        $body = (string) $response->getBody();

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertTrue(Parser::decode($body)->success, $body);
    }

    public function testPostSyntaxError(): void
    {
        $response = $this->sendValidate(WorkerPHPLocal::class, ['code' => $this->getCode('return $response->ok(')]);

        $body = (string) $response->getBody();
        $data = Parser::decode($body);

        $this->assertEquals(400, $response->getStatusCode(), $body);
        $this->assertFalse($data->success, $body);
        $this->assertStringStartsWith("The action config is invalid:\n- [code line 6] Syntax error, unexpected '}'", $data->message, $body);
    }

    public function testPostUnknownConnection(): void
    {
        $response = $this->sendValidate(WorkerPHPLocal::class, ['code' => $this->getCode("\$connector->getConnection('Unknown');")]);

        $body = (string) $response->getBody();
        $data = Parser::decode($body);

        $this->assertEquals(400, $response->getStatusCode(), $body);
        $this->assertFalse($data->success, $body);
        $this->assertStringStartsWith("The action config is invalid:\n- [code line 5] Warning: The connection \"Unknown\" does not exist, available connections are: ", $data->message, $body);
        $this->assertStringContainsString('"System"', $data->message, $body);
    }

    public function testCreateInvalid(): void
    {
        $response = $this->sendRequest('/backend/action', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'name'   => 'Invalid-Code',
            'class'  => ClassName::serialize(WorkerPHPLocal::class),
            'config' => ['code' => $this->getCode('return $response->ok(')],
        ]));

        $body = (string) $response->getBody();
        $data = Parser::decode($body);

        $this->assertEquals(400, $response->getStatusCode(), $body);
        $this->assertStringStartsWith('The action config is invalid:', $data->message, $body);

        $count = $this->connection->fetchOne('SELECT COUNT(*) FROM fusio_action WHERE name = :name', ['name' => 'Invalid-Code']);
        $this->assertEquals(0, $count);
    }

    public function testCreateUnknownConnection(): void
    {
        // an unknown connection is only a warning, it must not block i.e. an import where the connection is created afterwards
        $response = $this->sendRequest('/backend/action', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'name'   => 'Unknown-Connection',
            'class'  => ClassName::serialize(WorkerPHPLocal::class),
            'config' => ['code' => $this->getCode("\$connector->getConnection('Unknown');")],
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(201, $response->getStatusCode(), $body);
    }

    public function testUpdateInvalid(): void
    {
        $actionId = Fixture::getReference('fusio_action', 'PHP-Local')->resolve($this->connection);

        $response = $this->sendRequest('/backend/action/' . $actionId, 'PUT', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'config' => ['code' => "<?php\n\nreturn 'foo';\n"],
        ]));

        $body = (string) $response->getBody();
        $data = Parser::decode($body);

        $this->assertEquals(400, $response->getStatusCode(), $body);
        $this->assertStringStartsWith('The action config is invalid:', $data->message, $body);
    }

    public function testUpdateWithoutConfig(): void
    {
        $actionId = Fixture::getReference('fusio_action', 'PHP-Local')->resolve($this->connection);

        $response = $this->sendRequest('/backend/action/' . $actionId, 'PUT', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'name' => 'PHP-Local-Renamed',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(200, $response->getStatusCode(), $body);
    }

    /**
     * @param class-string $class
     * @param array<string, mixed> $config
     */
    private function sendValidate(string $class, array $config): ResponseInterface
    {
        return $this->sendRequest('/backend/capability/action/validate', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'class'  => ClassName::serialize($class),
            'config' => $config,
        ]));
    }

    private function getCode(string $body): string
    {
        return <<<PHP
<?php

return function(\\Fusio\\Worker\\ExecuteRequest \$request, \\Fusio\\Worker\\ExecuteContext \$context, \\Fusio\\Engine\\ConnectorInterface \$connector, \\Fusio\\Engine\\Response\\FactoryInterface \$response, \\Fusio\\Engine\\DispatcherInterface \$dispatcher, \\Psr\\Log\\LoggerInterface \$logger) {
    \$connection = null;
    {$body}
};
PHP;
    }
}
