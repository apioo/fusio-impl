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

namespace Fusio\Impl\Tests\Backend\Api\Taxonomy;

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

        $this->id = Fixture::getReference('fusio_taxonomy', 'feature_a_a')->resolve($this->connection);
    }

    public function testGet(): void
    {
        $response = $this->sendRequest('/backend/taxonomy/' . $this->id, 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<JSON
{
    "kind": "[kind]",
    "id": 2,
    "parentId": 1,
    "status": 1,
    "name": "feature_a_a"
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testGetNotFound(): void
    {
        $response = $this->sendRequest('/backend/taxonomy/10', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $data = \json_decode($body);

        $this->assertEquals(404, $response->getStatusCode(), $body);
        $this->assertFalse($data->success);
        $this->assertStringStartsWith('Could not find taxonomy', $data->message);
    }

    public function testPost(): void
    {
        $payload = [
            'operations' => [Fixture::getReference('fusio_operation', 'test.listFoo')->resolve($this->connection)],
            'actions' => [Fixture::getReference('fusio_action', 'Inspect-Action')->resolve($this->connection)],
            'events' => [Fixture::getReference('fusio_event', 'foo-event')->resolve($this->connection)],
            'cronjobs' => [Fixture::getReference('fusio_cronjob', 'Test-Cron')->resolve($this->connection)],
            'triggers' => [Fixture::getReference('fusio_trigger', 'Test-Trigger')->resolve($this->connection)],
        ];

        $response = $this->sendRequest('/backend/taxonomy/' . $this->id, 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode($payload));

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<'JSON'
{
    "kind": "[kind]",
    "success": true,
    "message": "Moved objects to taxonomy successfully",
    "id": "2"
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);

        // check database
        foreach ($payload as $name => $ids) {
            $sql = $this->connection->createQueryBuilder()
                ->select('taxonomy_id')
                ->from('fusio_' . substr($name, 0, -1))
                ->where('id = :id')
                ->getSQL();

            $row = $this->connection->fetchAssociative($sql, ['id' => $ids[0]]);

            $this->assertEquals($this->id, $row['taxonomy_id'], $name);
        }
    }

    public function testPut(): void
    {
        $response = $this->sendRequest('/backend/taxonomy/' . $this->id, 'PUT', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'name' => 'foo',
        ]));

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<'JSON'
{
    "kind": "[kind]",
    "success": true,
    "message": "Taxonomy successfully updated",
    "id": "2"
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);

        // check database
        $sql = $this->connection->createQueryBuilder()
            ->select('id', 'status', 'name')
            ->from('fusio_taxonomy')
            ->where('id = :id')
            ->getSQL();

        $row = $this->connection->fetchAssociative($sql, ['id' => $this->id]);

        $this->assertEquals(1, $row['status']);
        $this->assertEquals('foo', $row['name']);
    }

    public function testDelete(): void
    {
        $response = $this->sendRequest('/backend/taxonomy/' . $this->id, 'DELETE', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<'JSON'
{
    "kind": "[kind]",
    "success": true,
    "message": "Taxonomy successfully deleted",
    "id": "2"
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);

        // check database
        $sql = $this->connection->createQueryBuilder()
            ->select('id', 'status')
            ->from('fusio_taxonomy')
            ->where('id = :id')
            ->getSQL();

        $row = $this->connection->fetchAssociative($sql, ['id' => $this->id]);

        $this->assertEquals(0, $row['status']);
    }
}
