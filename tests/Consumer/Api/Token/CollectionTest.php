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

namespace Fusio\Impl\Tests\Consumer\Api\Token;

use Fusio\Impl\Table\Token;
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
    use \Fusio\Impl\Tests\FullAccessToken;

    public function testGet(): void
    {
        $response = $this->sendRequest('/consumer/token', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ]);

        $body = (string) $response->getBody();
        $body = Normalizer::normalizeDate(Normalizer::normalize($body));

        $expect = <<<'JSON'
{
    "kind": "[kind]",
    "totalResults": 4,
    "startIndex": 0,
    "itemsPerPage": 16,
    "entry": [
        {
            "kind": "[kind]",
            "id": 7,
            "status": 1,
            "name": "Foo-App\/Expired",
            "scopes": [
                "bar"
            ],
            "ip": "127.0.0.1",
            "expire": "[date]",
            "date": "[datetime]"
        },
        {
            "kind": "[kind]",
            "id": 5,
            "status": 1,
            "name": "Developer\/Consumer",
            "scopes": [
                "consumer"
            ],
            "ip": "127.0.0.1",
            "expire": "[date]",
            "date": "[datetime]"
        },
        {
            "kind": "[kind]",
            "id": 3,
            "status": 1,
            "name": "Foo-App\/Consumer",
            "scopes": [
                "bar"
            ],
            "ip": "127.0.0.1",
            "expire": "[date]",
            "date": "[datetime]"
        },
        {
            "kind": "[kind]",
            "id": 2,
            "status": 1,
            "name": "Developer\/Consumer",
            "scopes": [
                "consumer",
                "authorization"
            ],
            "ip": "127.0.0.1",
            "expire": "[date]",
            "date": "[datetime]"
        }
    ]
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testGetSearch(): void
    {
        $response = $this->sendRequest('/consumer/token?search=oo', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ]);

        $body = (string) $response->getBody();
        $body = Normalizer::normalizeDate(Normalizer::normalize($body));

        $expect = <<<'JSON'
{
    "kind": "[kind]",
    "totalResults": 2,
    "startIndex": 0,
    "itemsPerPage": 16,
    "entry": [
        {
            "kind": "[kind]",
            "id": 7,
            "status": 1,
            "name": "Foo-App\/Expired",
            "scopes": [
                "bar"
            ],
            "ip": "127.0.0.1",
            "expire": "[date]",
            "date": "[datetime]"
        },
        {
            "kind": "[kind]",
            "id": 3,
            "status": 1,
            "name": "Foo-App\/Consumer",
            "scopes": [
                "bar"
            ],
            "ip": "127.0.0.1",
            "expire": "[date]",
            "date": "[datetime]"
        }
    ]
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testGetUnauthorized(): void
    {
        $response = $this->sendRequest('/consumer/token', 'GET', [
            'User-Agent' => 'Fusio TestCase',
        ]);

        $body = (string) $response->getBody();
        $data = \json_decode($body);

        $this->assertEquals(401, $response->getStatusCode(), $body);
        $this->assertFalse($data->success);
        $this->assertStringStartsWith('Missing authorization header', $data->message);
    }

    public function testPostNarrowToken(): void
    {
        // the token holds only consumer and authorization, so it must not obtain foo and bar which the user holds
        $response = $this->sendRequest('/consumer/token', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ], json_encode([
            'name' => 'Foo',
            'expire' => new \DateTime()->add(new \DateInterval('P4D'))->format('Y-m-d'),
            'scopes' => ['foo', 'bar']
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals('authorization', json_decode($body)->scope ?? null, $body);
    }

    public function testPost(): void
    {
        $this->grantAllScopes();

        $response = $this->sendRequest('/consumer/token', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ], json_encode([
            'name' => 'Foo',
            'expire' => new \DateTime()->add(new \DateInterval('P4D'))->format('Y-m-d'),
            'scopes' => ['foo', 'bar']
        ]));

        $body = (string) $response->getBody();
        $data = \json_decode($body);

        $this->assertNotEmpty($data->access_token);
        $this->assertEquals('bearer', $data->token_type);
        $this->assertTrue($data->expires_in > 0);
        $this->assertNotEmpty($data->refresh_token);
        $this->assertEquals('bar,foo,authorization', $data->scope);

        // check database
        $sql = $this->connection->createQueryBuilder()
            ->select('id', 'status', 'app_id', 'user_id', 'name', 'token', 'refresh', 'scope')
            ->from('fusio_token')
            ->orderBy('id', 'DESC')
            ->setFirstResult(0)
            ->setMaxResults(1)
            ->getSQL();

        $row = $this->connection->fetchAssociative($sql);

        $this->assertEquals(Token::STATUS_ACTIVE, $row['status']);
        $this->assertEquals(null, $row['app_id']);
        $this->assertEquals(2, $row['user_id']);
        $this->assertEquals('Foo', $row['name']);
        $this->assertNotEmpty($row['token']);
        $this->assertNotEmpty($row['refresh']);
        $this->assertEquals('bar,foo,authorization', $row['scope']);
    }

    public function testPut(): void
    {
        $response = $this->sendRequest('/consumer/token', 'PUT', [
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
        $response = $this->sendRequest('/consumer/token', 'DELETE', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ], json_encode([
            'foo' => 'bar',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(404, $response->getStatusCode(), $body);
    }
}
