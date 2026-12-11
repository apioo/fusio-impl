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

namespace Fusio\Impl\Tests\Backend\Api\Test;

use Fusio\Impl\Table\Test;
use Fusio\Impl\Tests\Authorization;
use Fusio\Impl\Tests\DbTestCase;
use Fusio\Impl\Tests\Normalizer;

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
        $response = $this->sendRequest('/backend/test/1', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<JSON
{
    "kind": "[kind]",
    "id": 1,
    "status": 1,
    "operationName": "test.listFoo",
    "message": "message",
    "response": "response",
    "config": {
        "uriFragments": "foo=bar",
        "parameters": "foo=bar",
        "headers": "foo=bar",
        "body": {
            "foo": "bar"
        }
    }
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testGetNotFound(): void
    {
        $response = $this->sendRequest('/backend/test/10', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $data = \json_decode($body);

        $this->assertEquals(404, $response->getStatusCode(), $body);
        $this->assertFalse($data->success);
        $this->assertStringStartsWith('Could not find test', $data->message);
    }

    public function testPost(): void
    {
        $response = $this->sendRequest('/backend/test/1', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $data = \json_decode($body);

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertEquals(1, $data->id);
        $this->assertEquals('test.listFoo', $data->operationName);
        $this->assertEquals(Test::STATUS_SUCCESS, $data->status, $body);
        $this->assertNotEmpty($data->response);

        // the result is stored
        $this->assertEquals(Test::STATUS_SUCCESS, $this->getTestStatus(1));
    }

    public function testPostNotFound(): void
    {
        $response = $this->sendRequest('/backend/test/10', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $data = \json_decode($body);

        $this->assertEquals(404, $response->getStatusCode(), $body);
        $this->assertFalse($data->success);
        $this->assertStringStartsWith('Could not find test', $data->message);
    }

    public function testPostDisabled(): void
    {
        $this->connection->update('fusio_test', ['status' => Test::STATUS_DISABLED], ['id' => 1]);

        $response = $this->sendRequest('/backend/test/1', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $data = \json_decode($body);

        $this->assertEquals(400, $response->getStatusCode(), $body);
        $this->assertFalse($data->success);
        $this->assertStringStartsWith('The test is disabled', $data->message);
        $this->assertEquals(Test::STATUS_DISABLED, $this->getTestStatus(1));
    }

    public function testPutResetsStatus(): void
    {
        $this->connection->update('fusio_test', ['status' => Test::STATUS_SUCCESS], ['id' => 1]);

        // a changed config without a status resets the test to pending
        $this->updateTest(['config' => ['body' => ['foo' => 'baz']]]);
        $this->assertEquals(Test::STATUS_PENDING, $this->getTestStatus(1));

        // also if the client sends back the old status
        $this->connection->update('fusio_test', ['status' => Test::STATUS_ERROR], ['id' => 1]);
        $this->updateTest(['status' => Test::STATUS_ERROR, 'config' => ['body' => ['foo' => 'baz']]]);
        $this->assertEquals(Test::STATUS_PENDING, $this->getTestStatus(1));
    }

    public function testPutDisabledStaysDisabled(): void
    {
        $this->updateTest(['status' => Test::STATUS_DISABLED]);
        $this->assertEquals(Test::STATUS_DISABLED, $this->getTestStatus(1));

        // without a status the test stays disabled
        $this->updateTest(['config' => ['body' => ['foo' => 'baz']]]);
        $this->assertEquals(Test::STATUS_DISABLED, $this->getTestStatus(1));

        // an explicit other status enables the test, as pending
        $this->updateTest(['status' => Test::STATUS_PENDING, 'config' => ['body' => ['foo' => 'baz']]]);
        $this->assertEquals(Test::STATUS_PENDING, $this->getTestStatus(1));
    }

    public function testPut(): void
    {
        $payload = [
            'foo' => 'bar'
        ];

        $response = $this->sendRequest('/backend/test/1', 'PUT', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'status' => Test::STATUS_DISABLED,
            'config' => [
                'uriFragments' => 'bar=bar',
                'parameters' => 'bar=bar',
                'headers' => 'Content-Type=text/xml',
                'body' => $payload,
            ],
        ]));

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<'JSON'
{
    "kind": "[kind]",
    "success": true,
    "message": "Test successfully updated",
    "id": "1"
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);

        // check database
        $sql = $this->connection->createQueryBuilder()
            ->select('id', 'status', 'uri_fragments', 'parameters', 'headers', 'body')
            ->from('fusio_test')
            ->where('id = 1')
            ->getSQL();

        $row = $this->connection->fetchAssociative($sql);

        $this->assertEquals(1, $row['id']);
        $this->assertEquals(Test::STATUS_DISABLED, $row['status']);
        $this->assertEquals('bar=bar', $row['uri_fragments']);
        $this->assertEquals('bar=bar', $row['parameters']);
        $this->assertEquals('Content-Type=text/xml', $row['headers']);
        $this->assertJsonStringEqualsJsonString(json_encode($payload), $row['body']);
    }

    public function testDelete(): void
    {
        $response = $this->sendRequest('/backend/test/1', 'DELETE', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'foo' => 'bar',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(404, $response->getStatusCode(), $body);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function updateTest(array $payload): void
    {
        $response = $this->sendRequest('/backend/test/1', 'PUT', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode($payload));

        $this->assertEquals(200, $response->getStatusCode(), (string) $response->getBody());
    }

    private function getTestStatus(int $id): int
    {
        return (int) $this->connection->fetchOne('SELECT status FROM fusio_test WHERE id = :id', ['id' => $id]);
    }

    #[\Override]
    protected function isTransactional(): bool
    {
        return false;
    }
}
