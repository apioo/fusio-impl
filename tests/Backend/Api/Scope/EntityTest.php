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

namespace Fusio\Impl\Tests\Backend\Api\Scope;

use Fusio\Impl\Table;
use Fusio\Impl\Tests\Authorization;
use Fusio\Impl\Tests\DbTestCase;
use Fusio\Impl\Tests\Fixture;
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
    private int $id;

    protected function setUp(): void
    {
        parent::setUp();

        $this->id = Fixture::getReference('fusio_scope', 'bar')->resolve($this->connection);
    }

    public function testGet(): void
    {
        $response = $this->sendRequest('/backend/scope/' . $this->id, 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<JSON
{
    "kind": "[kind]",
    "id": {$this->id},
    "status": 1,
    "name": "bar",
    "description": "Bar access",
    "operations": [
        {
            "id": {$this->getScopeOperationId('mime.xml')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('mime.xml')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('mime.text')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('mime.text')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('mime.multipart')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('mime.multipart')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('mime.json')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('mime.json')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('mime.form')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('mime.form')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('mime.binary')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('mime.binary')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('inspect.delete')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('inspect.delete')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('inspect.patch')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('inspect.patch')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('inspect.put')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('inspect.put')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('inspect.post')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('inspect.post')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('inspect.get')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('inspect.get')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('test.createBar')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('test.createBar')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('test.createFoo')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('test.createFoo')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('test.listFoo')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('test.listFoo')},
            "allow": true
        }
    ]
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testGetByName(): void
    {
        $response = $this->sendRequest('/backend/scope/~bar', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<JSON
{
    "kind": "[kind]",
    "id": {$this->id},
    "status": 1,
    "name": "bar",
    "description": "Bar access",
    "operations": [
        {
            "id": {$this->getScopeOperationId('mime.xml')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('mime.xml')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('mime.text')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('mime.text')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('mime.multipart')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('mime.multipart')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('mime.json')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('mime.json')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('mime.form')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('mime.form')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('mime.binary')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('mime.binary')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('inspect.delete')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('inspect.delete')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('inspect.patch')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('inspect.patch')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('inspect.put')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('inspect.put')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('inspect.post')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('inspect.post')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('inspect.get')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('inspect.get')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('test.createBar')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('test.createBar')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('test.createFoo')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('test.createFoo')},
            "allow": true
        },
        {
            "id": {$this->getScopeOperationId('test.listFoo')},
            "scopeId": {$this->id},
            "operationId": {$this->getOperationId('test.listFoo')},
            "allow": true
        }
    ]
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testGetNotFound(): void
    {
        $response = $this->sendRequest('/backend/scope/100', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $data = \json_decode($body);

        $this->assertEquals(404, $response->getStatusCode(), $body);
        $this->assertFalse($data->success);
        $this->assertStringStartsWith('Could not find scope', $data->message);
    }

    public function testGetDeleted(): void
    {
        $this->connection->executeStatement('UPDATE fusio_scope SET status = :status WHERE id = :id', ['status' => Table\Scope::STATUS_DELETED, 'id' => $this->id]);

        $response = $this->sendRequest('/backend/scope/' . $this->id, 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $data = \json_decode($body);

        $this->assertEquals(410, $response->getStatusCode(), $body);
        $this->assertFalse($data->success);
        $this->assertStringStartsWith('Scope was deleted', $data->message);
    }

    public function testPost(): void
    {
        $response = $this->sendRequest('/backend/scope/' . $this->id, 'POST', [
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
        $metadata = [
            'foo' => 'bar'
        ];

        $response = $this->sendRequest('/backend/scope/' . $this->id, 'PUT', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'name'     => 'Test',
            'metadata' => $metadata,
        ]));

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<JSON
{
    "kind": "[kind]",
    "success": true,
    "message": "Scope successfully updated",
    "id": "{$this->id}"
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);

        // check database
        $sql = $this->connection->createQueryBuilder()
            ->select('id', 'name', 'metadata')
            ->from('fusio_scope')
            ->where('id = ' . $this->id)
            ->getSQL();

        $row = $this->connection->fetchAssociative($sql);

        $this->assertEquals('Test', $row['name']);
        $this->assertJsonStringEqualsJsonString(json_encode($metadata), $row['metadata']);
    }

    public function testDelete(): void
    {
        // delete all scope references to successful delete an scope
        $this->connection->executeStatement('DELETE FROM fusio_app_scope WHERE scope_id = :scope_id', ['scope_id' => $this->id]);
        $this->connection->executeStatement('DELETE FROM fusio_user_scope WHERE scope_id = :scope_id', ['scope_id' => $this->id]);
        $this->connection->executeStatement('DELETE FROM fusio_plan_scope WHERE scope_id = :scope_id', ['scope_id' => $this->id]);

        $response = $this->sendRequest('/backend/scope/' . $this->id, 'DELETE', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<JSON
{
    "kind": "[kind]",
    "success": true,
    "message": "Scope successfully deleted",
    "id": "{$this->id}"
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);

        // check database
        $sql = $this->connection->createQueryBuilder()
            ->select('id', 'status')
            ->from('fusio_scope')
            ->where('id = ' . $this->id)
            ->getSQL();

        $row = $this->connection->fetchAssociative($sql);

        $this->assertEquals(Table\Scope::STATUS_DELETED, $row['status']);
    }

    public function testDeleteAppScopeAssigned(): void
    {
        $this->connection->executeStatement('DELETE FROM fusio_user_scope WHERE scope_id = :scope_id', ['scope_id' => $this->id]);

        $response = $this->sendRequest('/backend/scope/' . $this->id, 'DELETE', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $data = \json_decode($body);

        $this->assertEquals(409, $response->getStatusCode(), $body);
        $this->assertStringStartsWith('Scope is assigned to an app', $data->message);

        // check database
        $sql = $this->connection->createQueryBuilder()
            ->select('id')
            ->from('fusio_scope')
            ->where('id = :id')
            ->getSQL();

        $row = $this->connection->fetchAssociative($sql, ['id' => $this->id]);

        $this->assertNotEmpty($row);
    }

    public function testDeleteUserScopeAssigned(): void
    {
        $this->connection->executeStatement('DELETE FROM fusio_app_scope WHERE scope_id = :scope_id', ['scope_id' => $this->id]);

        $response = $this->sendRequest('/backend/scope/' . $this->id, 'DELETE', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $data = \json_decode($body);

        $this->assertEquals(409, $response->getStatusCode(), $body);
        $this->assertStringStartsWith('Scope is assigned to an user', $data->message);

        // check database
        $sql = $this->connection->createQueryBuilder()
            ->select('id')
            ->from('fusio_scope')
            ->where('id = :id')
            ->getSQL();

        $row = $this->connection->fetchAssociative($sql, ['id' => $this->id]);

        $this->assertNotEmpty($row);
    }

    private function getOperationId(string $name): int
    {
        return Fixture::getReference('fusio_operation', $name)->resolve($this->connection);
    }

    /**
     * The scope operation has no name, so we resolve it through the scope and the operation
     */
    private function getScopeOperationId(string $operationName): int
    {
        return (int) $this->connection->fetchOne('SELECT id FROM fusio_scope_operation WHERE scope_id = :scope_id AND operation_id = :operation_id', [
            'scope_id' => $this->id,
            'operation_id' => $this->getOperationId($operationName),
        ]);
    }
}
