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

namespace Fusio\Impl\Tests\Backend\Api\Schema;

use Fusio\Impl\Tests\Assert;
use Fusio\Impl\Tests\Authorization;
use Fusio\Impl\Tests\DbTestCase;
use Fusio\Impl\Tests\Normalizer;
use PSX\Framework\Test\Environment;
use PSX\Schema\SchemaInterface;
use PSX\Schema\SchemaManagerInterface;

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
        $response = $this->sendRequest('/backend/schema', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<'JSON'
{
    "kind": "[kind]",
    "totalResults": 4,
    "startIndex": 0,
    "itemsPerPage": 16,
    "entry": [
        {
            "kind": "[kind]",
            "id": 4,
            "status": 1,
            "name": "Entry-Schema"
        },
        {
            "kind": "[kind]",
            "id": 3,
            "status": 1,
            "name": "Collection-Schema",
            "metadata": {
                "foo": "bar"
            }
        },
        {
            "kind": "[kind]",
            "id": 2,
            "status": 1,
            "name": "Message"
        },
        {
            "kind": "[kind]",
            "id": 1,
            "status": 1,
            "name": "Passthru"
        }
    ]
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testGetSearch(): void
    {
        $response = $this->sendRequest('/backend/schema?search=Entry', 'GET', [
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
            "id": 4,
            "status": 1,
            "name": "Entry-Schema"
        }
    ]
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testGetCount(): void
    {
        $response = $this->sendRequest('/backend/schema?count=80', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<'JSON'
{
    "kind": "[kind]",
    "totalResults": 4,
    "startIndex": 0,
    "itemsPerPage": 80,
    "entry": [
        {
            "kind": "[kind]",
            "id": 4,
            "status": 1,
            "name": "Entry-Schema"
        },
        {
            "kind": "[kind]",
            "id": 3,
            "status": 1,
            "name": "Collection-Schema",
            "metadata": {
                "foo": "bar"
            }
        },
        {
            "kind": "[kind]",
            "id": 2,
            "status": 1,
            "name": "Message"
        },
        {
            "kind": "[kind]",
            "id": 1,
            "status": 1,
            "name": "Passthru"
        }
    ]
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testPost(): void
    {
        $metadata = [
            'foo' => 'bar'
        ];

        $schema = <<<'JSON'
{
    "$import": {
        "entry": "schema:///Entry-Schema"
    },
    "definitions": {
        "Bar": {
            "type": "object",
            "properties": {
                "title": {
                    "type": "string"
                },
                "foo": {
                    "$ref": "entry:Entry-Schema"
                }
            }
        }
    },
    "$ref": "Bar"
}
JSON;

        $response = $this->sendRequest('/backend/schema', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'name'     => 'Bar-Schema',
            'source'   => \json_decode($schema),
            'metadata' => $metadata,
        ]));

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect = <<<'JSON'
{
    "kind": "[kind]",
    "success": true,
    "message": "Schema successfully created",
    "id": "5"
}
JSON;

        $this->assertEquals(201, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);

        // check database
        Assert::assertSchema($this->connection, 'Bar-Schema', $schema, $metadata);

        // test schema
        /** @var SchemaManagerInterface $schemaManager */
        $schemaManager = Environment::getService(SchemaManagerInterface::class);
        $schema = $schemaManager->getSchema('schema:///Bar-Schema');

        $this->assertInstanceOf(SchemaInterface::class, $schema);
        $this->assertEquals(['entry:Entry', 'self:Bar'], array_keys($schema->getDefinitions()->getAllTypes()));
    }

    public function testPostTypes(): void
    {
        // the schema agent produces a list of types instead of a TypeSchema definitions map, the backend converts it
        $types = <<<'JSON'
{
    "types": [
        {
            "name": "TodoCollection",
            "type": "object",
            "description": "Collection of todo items",
            "parent": null,
            "reference": null,
            "properties": [
                {"name": "totalResults", "type": "integer", "reference": null, "description": "Total number of todo items", "nullable": false, "deprecated": false},
                {"name": "entries", "type": "array", "reference": "TodoItem", "description": "List of todo items", "nullable": false, "deprecated": false}
            ]
        },
        {
            "name": "TodoItem",
            "type": "object",
            "description": "A single todo item",
            "parent": null,
            "reference": null,
            "properties": [
                {"name": "title", "type": "string", "reference": null, "description": "Title of the todo", "nullable": false, "deprecated": false}
            ]
        }
    ],
    "root": 0
}
JSON;

        $response = $this->sendRequest('/backend/schema', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'name'     => 'Todo-Collection',
            'source'   => \json_decode($types),
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(201, $response->getStatusCode(), $body);

        // check database
        $source = $this->connection->fetchOne('SELECT source FROM fusio_schema WHERE name = :name', ['name' => 'Todo-Collection']);

        $expect = <<<'JSON'
{
    "definitions": {
        "TodoCollection": {
            "description": "Collection of todo items",
            "type": "struct",
            "properties": {
                "totalResults": {
                    "deprecated": false,
                    "description": "Total number of todo items",
                    "nullable": false,
                    "type": "integer"
                },
                "entries": {
                    "deprecated": false,
                    "description": "List of todo items",
                    "nullable": false,
                    "type": "array",
                    "schema": {
                        "type": "reference",
                        "target": "TodoItem"
                    }
                }
            }
        },
        "TodoItem": {
            "description": "A single todo item",
            "type": "struct",
            "properties": {
                "title": {
                    "deprecated": false,
                    "description": "Title of the todo",
                    "nullable": false,
                    "type": "string"
                }
            }
        }
    },
    "root": "TodoCollection",
    "operations": {}
}
JSON;

        $this->assertJsonStringEqualsJsonString($expect, $source, $source);

        // test schema
        /** @var SchemaManagerInterface $schemaManager */
        $schemaManager = Environment::getService(SchemaManagerInterface::class);
        $schema = $schemaManager->getSchema('schema:///Todo-Collection');

        $this->assertInstanceOf(SchemaInterface::class, $schema);
        $this->assertEquals(['self:TodoCollection', 'self:TodoItem'], array_keys($schema->getDefinitions()->getAllTypes()));
    }

    public function testPostTypesInvalid(): void
    {
        $response = $this->sendRequest('/backend/schema', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'name'     => 'Invalid-Types',
            'source'   => ['types' => ['foo'], 'root' => 0],
        ]));

        $body = (string) $response->getBody();
        $data = \json_decode($body);

        $this->assertEquals(400, $response->getStatusCode(), $body);
        $this->assertStringStartsWith('Could not convert the provided schema types into a TypeSchema', $data->message, $body);
    }

    public function testPut(): void
    {
        $response = $this->sendRequest('/backend/schema', 'PUT', [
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
        $response = $this->sendRequest('/backend/schema', 'DELETE', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ], json_encode([
            'foo' => 'bar',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(404, $response->getStatusCode(), $body);
    }
}
