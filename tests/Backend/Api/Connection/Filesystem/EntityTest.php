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

namespace Fusio\Impl\Tests\Backend\Api\Connection\Filesystem;

use Fusio\Impl\Tests\Authorization;
use Fusio\Impl\Tests\DbTestCase;

/**
 * EntityTest
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class EntityTest extends DbTestCase
{
    public function testGet(): void
    {
        $response = $this->sendRequest('/backend/connection/LocalFilesystem/filesystem/bd7dfa50-677d-3a48-92fa-0cee40732ff3', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body   = (string) $response->getBody();
        $expect = file_get_contents(__DIR__ . '/../../../../resources/collection_schema.json');

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertNotEmpty($response->getHeader('ETag'), $body);
        $this->assertEquals('application/json', $response->getHeader('Content-Type'), $body);
        $this->assertNotEmpty($response->getHeader('Last-Modified'), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testGetNotFound(): void
    {
        $response = $this->sendRequest('/backend/connection/LocalFilesystem/filesystem/foobar', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $data = \json_decode($body);

        $this->assertEquals(404, $response->getStatusCode(), $body);
        $this->assertFalse($data->success);
        $this->assertStringStartsWith('Provided id does not exist', $data->message);
    }

    public function testGetInvalidConnection(): void
    {
        $response = $this->sendRequest('/backend/connection/FusioHttpClient/filesystem/bd7dfa50-677d-3a48-92fa-0cee40732ff3', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $data = \json_decode($body);

        $this->assertEquals(400, $response->getStatusCode(), $body);
        $this->assertFalse($data->success);
        $this->assertStringStartsWith('Provided an invalid connection', $data->message);
    }

    public function testPost(): void
    {
        $response = $this->sendRequest('/backend/connection/LocalFilesystem/filesystem/bd7dfa50-677d-3a48-92fa-0cee40732ff3', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'foo' => 'bar',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(404, $response->getStatusCode(), $body);
    }

    public function testPut(): void
    {
        $this->markTestSkipped('File upload is difficult to test');
    }

    public function testDelete(): void
    {
        $this->markTestSkipped('File upload is difficult to test');
    }

    #[\Override]
    protected function isTransactional(): bool
    {
        return false;
    }
}
