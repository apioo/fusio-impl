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

namespace Fusio\Impl\Tests\Backend\Api\Agent;

use Fusio\Impl\Table;
use Fusio\Impl\Tests\Authorization;
use Fusio\Impl\Tests\DbTestCase;
use Fusio\Impl\Tests\Normalizer;

/**
 * CollectionTest
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class CollectionTest extends DbTestCase
{
    public function testGet(): void
    {
        $response = $this->sendRequest('/backend/agent', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<'JSON'
{
    "kind": "[kind]",
    "totalResults": 7,
    "startIndex": 0,
    "itemsPerPage": 16,
    "entry": [
        {
            "kind": "[kind]",
            "id": 7,
            "status": 1,
            "connection": 8,
            "public": true,
            "type": 0,
            "name": "agent-test",
            "description": "An agent test",
            "outgoing": "schema:\/\/Entry-Schema",
            "insertDate": "[datetime]"
        },
        {
            "kind": "[kind]",
            "id": 6,
            "status": 1,
            "public": false,
            "type": 5,
            "name": "Fusio-Seed",
            "description": "Inserts data into existing database tables, either realistic test records or accurate factual data for production.",
            "outgoing": "php+class:\/\/Fusio.Model.Agent.Seed",
            "insertDate": "[datetime]"
        },
        {
            "kind": "[kind]",
            "id": 5,
            "status": 1,
            "public": false,
            "type": 4,
            "name": "Fusio-Database",
            "description": "Creates database tables including columns, indexes and foreign keys on a SQL connection.",
            "outgoing": "php+class:\/\/Fusio.Model.Agent.Database",
            "insertDate": "[datetime]"
        },
        {
            "kind": "[kind]",
            "id": 4,
            "status": 1,
            "public": false,
            "type": 3,
            "name": "Fusio-Schema",
            "description": "Creates or changes a schema which describes and validates the request or response body of an operation.",
            "outgoing": "php+class:\/\/Fusio.Model.Agent.Schema",
            "insertDate": "[datetime]"
        },
        {
            "kind": "[kind]",
            "id": 3,
            "status": 1,
            "public": false,
            "type": 2,
            "name": "Fusio-Action",
            "description": "Writes or changes the PHP business logic (action) of an operation, e.g. database queries, calls to external APIs or data transformations.",
            "insertDate": "[datetime]"
        },
        {
            "kind": "[kind]",
            "id": 2,
            "status": 1,
            "public": false,
            "type": 1,
            "name": "Fusio-Architect",
            "description": "Designs and builds a complete API from a requirement, plans the operations and creates the database tables, schemas, actions and operations. Use it for a feature which needs more than a single action or schema.",
            "outgoing": "php+class:\/\/Fusio.Model.Agent.Blueprint",
            "insertDate": "[datetime]"
        },
        {
            "kind": "[kind]",
            "id": 1,
            "status": 1,
            "public": false,
            "type": 0,
            "name": "Fusio-General",
            "description": "Answers questions about this instance and helps to debug it, inspects operations, actions, schemas, connections, database tables and logs. Read-only, it does not create or change anything.",
            "insertDate": "[datetime]"
        }
    ]
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testGetSearch(): void
    {
        $response = $this->sendRequest('/backend/agent?search=tes', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<'JSON'
{
    "kind": "[kind]",
    "totalResults": 1,
    "startIndex": 0,
    "itemsPerPage": 16,
    "entry": [
        {
            "kind": "[kind]",
            "id": 7,
            "status": 1,
            "connection": 8,
            "public": true,
            "type": 0,
            "name": "agent-test",
            "description": "An agent test",
            "outgoing": "schema:\/\/Entry-Schema",
            "insertDate": "[datetime]"
        }
    ]
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testGetCount(): void
    {
        $response = $this->sendRequest('/backend/agent?count=80', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<'JSON'
{
    "kind": "[kind]",
    "totalResults": 7,
    "startIndex": 0,
    "itemsPerPage": 80,
    "entry": [
        {
            "kind": "[kind]",
            "id": 7,
            "status": 1,
            "connection": 8,
            "public": true,
            "type": 0,
            "name": "agent-test",
            "description": "An agent test",
            "outgoing": "schema:\/\/Entry-Schema",
            "insertDate": "[datetime]"
        },
        {
            "kind": "[kind]",
            "id": 6,
            "status": 1,
            "public": false,
            "type": 5,
            "name": "Fusio-Seed",
            "description": "Inserts data into existing database tables, either realistic test records or accurate factual data for production.",
            "outgoing": "php+class:\/\/Fusio.Model.Agent.Seed",
            "insertDate": "[datetime]"
        },
        {
            "kind": "[kind]",
            "id": 5,
            "status": 1,
            "public": false,
            "type": 4,
            "name": "Fusio-Database",
            "description": "Creates database tables including columns, indexes and foreign keys on a SQL connection.",
            "outgoing": "php+class:\/\/Fusio.Model.Agent.Database",
            "insertDate": "[datetime]"
        },
        {
            "kind": "[kind]",
            "id": 4,
            "status": 1,
            "public": false,
            "type": 3,
            "name": "Fusio-Schema",
            "description": "Creates or changes a schema which describes and validates the request or response body of an operation.",
            "outgoing": "php+class:\/\/Fusio.Model.Agent.Schema",
            "insertDate": "[datetime]"
        },
        {
            "kind": "[kind]",
            "id": 3,
            "status": 1,
            "public": false,
            "type": 2,
            "name": "Fusio-Action",
            "description": "Writes or changes the PHP business logic (action) of an operation, e.g. database queries, calls to external APIs or data transformations.",
            "insertDate": "[datetime]"
        },
        {
            "kind": "[kind]",
            "id": 2,
            "status": 1,
            "public": false,
            "type": 1,
            "name": "Fusio-Architect",
            "description": "Designs and builds a complete API from a requirement, plans the operations and creates the database tables, schemas, actions and operations. Use it for a feature which needs more than a single action or schema.",
            "outgoing": "php+class:\/\/Fusio.Model.Agent.Blueprint",
            "insertDate": "[datetime]"
        },
        {
            "kind": "[kind]",
            "id": 1,
            "status": 1,
            "public": false,
            "type": 0,
            "name": "Fusio-General",
            "description": "Answers questions about this instance and helps to debug it, inspects operations, actions, schemas, connections, database tables and logs. Read-only, it does not create or change anything.",
            "insertDate": "[datetime]"
        }
    ]
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testPost(): void
    {
        $response = $this->sendRequest('/backend/agent', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'connection' => 8,
            'type' => Table\Agent::TYPE_GENERAL,
            'name' => 'my-agent',
            'description' => 'A short agent description',
            'introduction' => 'Your an helpful agent which returns only useful information',
        ]));

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<'JSON'
{
    "kind": "[kind]",
    "success": true,
    "message": "Agent successfully created",
    "id": "8"
}
JSON;

        $this->assertEquals(201, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);

        // check database
        $sql = $this->connection->createQueryBuilder()
            ->select('status', 'type', 'name', 'description', 'introduction')
            ->from('fusio_agent')
            ->orderBy('id', 'DESC')
            ->setFirstResult(0)
            ->setMaxResults(1)
            ->getSQL();

        $row = $this->connection->fetchAssociative($sql);

        $this->assertEquals(1, $row['status']);
        $this->assertEquals(0, $row['type']);
        $this->assertEquals('my-agent', $row['name']);
        $this->assertEquals('A short agent description', $row['description']);
        $this->assertEquals('Your an helpful agent which returns only useful information', $row['introduction']);
    }

    public function testPut(): void
    {
        $response = $this->sendRequest('/backend/agent', 'PUT', [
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
        $response = $this->sendRequest('/backend/agent', 'DELETE', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'foo' => 'bar',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(404, $response->getStatusCode(), $body);
    }
}
