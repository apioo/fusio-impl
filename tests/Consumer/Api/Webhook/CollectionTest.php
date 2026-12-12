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

namespace Fusio\Impl\Tests\Consumer\Api\Webhook;

use Fusio\Impl\Table;
use Fusio\Impl\Tests\Authorization;
use Fusio\Impl\Tests\DbTestCase;
use Fusio\Impl\Tests\Fixture;
use Fusio\Impl\Tests\Normalizer;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * CollectionTest
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class CollectionTest extends DbTestCase
{
    private ?int $eventFooId = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->eventFooId = Fixture::getReference('fusio_event', 'foo-event')->resolve($this->connection);
    }

    public function testGet(): void
    {
        $response = $this->sendRequest('/consumer/webhook', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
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
            "id": 2,
            "status": 1,
            "name": "pong",
            "event": "foo-event",
            "endpoint": "http:\/\/www.fusio-project.org\/ping"
        }
    ]
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testGetSearch(): void
    {
        $response = $this->sendRequest('/consumer/webhook?search=on', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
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
            "id": 2,
            "status": 1,
            "name": "pong",
            "event": "foo-event",
            "endpoint": "http:\/\/www.fusio-project.org\/ping"
        }
    ]
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testPost(): void
    {
        $response = $this->sendRequest('/consumer/webhook', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ], json_encode([
            'event' => 'foo-event',
            'name' => 'test',
            'endpoint' => 'http://10.0.0.5/new-callback.php',
        ]));

        $body = (string) $response->getBody();
        $data = \json_decode($body);

        $this->assertEquals(201, $response->getStatusCode(), $body);
        $this->assertInstanceOf(\stdClass::class, $data, $body);
        $this->assertTrue($data->success, $body);
        $this->assertEquals('Webhook successfully created', $data->success, $body);
        $this->assertNotEmpty($data->id, $body);

        // check database
        $sql = $this->connection->createQueryBuilder()
            ->select('id', 'event_id', 'user_id', 'status', 'name', 'endpoint')
            ->from('fusio_webhook')
            ->where('id = :id')
            ->getSQL();

        $row = $this->connection->fetchAssociative($sql, ['id' => $data->id]);

        $this->assertEquals($data->id, $row['id']);
        $this->assertEquals($this->eventFooId, $row['event_id']);
        $this->assertEquals(2, $row['user_id']);
        $this->assertEquals(1, $row['status']);
        $this->assertEquals('test', $row['name']);
        $this->assertEquals('http://10.0.0.5/new-callback.php', $row['endpoint']);
    }

    public function testPostEmptyEndpoint(): void
    {
        $response = $this->sendRequest('/consumer/webhook', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ], json_encode([
            'event' => 'foo-event',
            'endpoint' => '',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(400, $response->getStatusCode(), $body);
        $this->assertStringContainsString('Webhook endpoint must contain a value', $body, $body);
    }

    public function testPostInvalidEndpoint(): void
    {
        $response = $this->sendRequest('/consumer/webhook', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ], json_encode([
            'event' => 'foo-event',
            'endpoint' => 'foobar',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(400, $response->getStatusCode(), $body);
        $this->assertStringContainsString('Webhook endpoint must be a valid url', $body, $body);
    }

    #[DataProvider('providerForeignCategoryEvent')]
    public function testPostForeignCategoryEvent(string $eventName): void
    {
        // the event exists but belongs to a category which is not accessible for the consumer
        $eventId = $this->connection->fetchOne('SELECT id FROM fusio_event WHERE name = :name', ['name' => $eventName]);
        $this->assertNotEmpty($eventId);

        $response = $this->sendRequest('/consumer/webhook', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ], json_encode([
            'event' => $eventName,
            'name' => 'test',
            'endpoint' => 'http://10.0.0.5/new-callback.php',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(400, $response->getStatusCode(), $body);
        $this->assertStringContainsString('Event does not exist', $body, $body);
    }

    /**
     * @return list<array{string}>
     */
    public static function providerForeignCategoryEvent(): array
    {
        return [
            ['fusio.connection.create'],
            ['fusio.connection.update'],
            ['fusio.user.delete'],
            ['fusio.app.delete'],
        ];
    }

    public function testPostDeletedEvent(): void
    {
        $this->connection->update('fusio_event', ['status' => Table\Event::STATUS_DELETED], ['id' => $this->eventFooId]);

        $response = $this->sendRequest('/consumer/webhook', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ], json_encode([
            'event' => 'foo-event',
            'name' => 'test',
            'endpoint' => 'http://10.0.0.5/new-callback.php',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(400, $response->getStatusCode(), $body);
        $this->assertStringContainsString('Event does not exist', $body, $body);
    }

    public function testPut(): void
    {
        $response = $this->sendRequest('/consumer/webhook', 'PUT', [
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
        $response = $this->sendRequest('/consumer/webhook', 'DELETE', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ], json_encode([
            'foo' => 'bar',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(404, $response->getStatusCode(), $body);
    }
}
