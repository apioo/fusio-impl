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

namespace Fusio\Impl\Tests\Backend\Sdk;

use Fusio\Impl\Tests\Authorization;
use Fusio\Impl\Tests\DbTestCase;
use Fusio\Impl\Tests\Normalizer;
use PSX\Framework\Test\Environment;

/**
 * GenerateTest
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class GenerateTest extends DbTestCase
{
    public function testGet(): void
    {
        $sdkDir = Environment::getConfig('psx_path_public') . '/sdk';
        if (is_dir($sdkDir) && count(scandir($sdkDir)) > 2) {
            $this->markTestSkipped('The SDK folder already contains a release');
        }

        $response = $this->sendRequest('/backend/sdk', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<'JSON'
{
    "kind": "[kind]",
    "types": {
        "client-csharp": "",
        "client-go": "",
        "client-java": "",
        "client-kotlin": "",
        "client-php": "",
        "client-python": "",
        "client-rust": "",
        "client-typescript": "",
        "markup-client": "",
        "markup-html": "",
        "markup-markdown": "",
        "model-csharp": "",
        "model-go": "",
        "model-graphql": "",
        "model-html": "",
        "model-java": "",
        "model-jsonschema": "",
        "model-jsonschema-anthropic": "",
        "model-jsonschema-gemini": "",
        "model-jsonschema-openai": "",
        "model-kotlin": "",
        "model-markdown": "",
        "model-php": "",
        "model-protobuf": "",
        "model-python": "",
        "model-ruby": "",
        "model-rust": "",
        "model-swift": "",
        "model-typeschema": "",
        "model-typescript": "",
        "model-visualbasic": "",
        "server-csharp": "",
        "server-go": "",
        "server-java": "",
        "server-kotlin": "",
        "server-php": "",
        "server-python": "",
        "server-rust": "",
        "server-typescript": "",
        "spec-graphql": "",
        "spec-openapi": "",
        "spec-openrpc": "",
        "spec-typeapi": ""
    }
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testPost(): void
    {
        $sdkDir = Environment::getConfig('psx_path_public') . '/sdk';
        if (is_dir($sdkDir) && count(scandir($sdkDir)) > 2) {
            $this->markTestSkipped('The SDK folder already contains a release');
        }

        $response = $this->sendRequest('/backend/sdk', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'format' => 'client-php',
        ]));

        $body = (string) $response->getBody();

        $expect = <<<'JSON'
{
    "success": true,
    "message": "SDK successfully generated",
    "link": "http:\/\/127.0.0.1\/sdk\/sdk-client-php-app.zip"
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);

        // check zip file
        $this->assertTrue(is_file(Environment::getConfig('psx_path_public') . '/sdk/sdk-client-php-app.zip'));
    }

    public function testPut(): void
    {
        $response = $this->sendRequest('/backend/sdk', 'PUT', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'foo' => 'bar',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(404, $response->getStatusCode(), $body);
    }

    public function testDelete(): void
    {
        $response = $this->sendRequest('/backend/sdk', 'DELETE', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'foo' => 'bar',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(404, $response->getStatusCode(), $body);
    }
}
