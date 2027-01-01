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

use Fusio\Impl\Table;
use Fusio\Impl\Table\Token;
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
    use \Fusio\Impl\Tests\FullAccessToken;

    public function testGet(): void
    {
        $response = $this->sendRequest('/consumer/token/2', 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ]);

        $body = (string) $response->getBody();
        $body = Normalizer::normalizeDate(Normalizer::normalize($body));

        $data = json_decode($body);
        $sec  = $data->appSecret ?? null;
        $body = str_replace(trim(json_encode($sec), '"'), '[app_secret]', $body);

        $expect = <<<'JSON'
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
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testPost(): void
    {
        $response = $this->sendRequest('/consumer/token/2', 'POST', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ], json_encode([
            'foo' => 'bar',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(404, $response->getStatusCode(), $body);
    }

    public function testPutNarrowToken(): void
    {
        // token 3 holds the scope bar which the calling token does not hold
        $response = $this->sendRequest('/consumer/token/3', 'PUT', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ], json_encode([
            'name' => 'baz',
            'expire' => new \DateTime()->add(new \DateInterval('P4D'))->format('Y-m-d'),
        ]));

        $this->assertEquals(403, $response->getStatusCode(), (string) $response->getBody());
    }

    public function testPut(): void
    {
        $this->grantAllScopes();

        $response = $this->sendRequest('/consumer/token/3', 'PUT', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ], json_encode([
            'name' => 'baz',
            'expire' => new \DateTime()->add(new \DateInterval('P4D'))->format('Y-m-d'),
            'scopes' => ['foo', 'bar'], // scopes can not change on update
        ]));

        $body = (string) $response->getBody();
        $data = \json_decode($body);

        $this->assertObjectHasProperty('access_token', $data, $body);
        $this->assertNotEmpty($data->access_token);
        $this->assertEquals('bearer', $data->token_type);
        $this->assertNotEmpty($data->expires_in);
        $this->assertNotEmpty($data->refresh_token);
        $this->assertEquals('bar', $data->scope);

        // check database
        $sql = $this->connection->createQueryBuilder()
            ->select('id', 'status', 'app_id', 'user_id', 'name', 'token', 'refresh', 'scope')
            ->from('fusio_token')
            ->where('id = 3')
            ->getSQL();

        $row = $this->connection->fetchAssociative($sql);

        // the original token gets deleted
        $this->assertEquals(3, $row['id']);
        $this->assertEquals(Token::STATUS_DELETED, $row['status']);

        // and we a new token was created
        $sql = $this->connection->createQueryBuilder()
            ->select('id', 'status', 'app_id', 'user_id', 'name', 'token', 'refresh', 'scope')
            ->from('fusio_token')
            ->where('token = :token')
            ->getSQL();

        $row = $this->connection->fetchAssociative($sql, ['token' => $data->access_token]);

        $this->assertEquals(Token::STATUS_ACTIVE, $row['status']);
        $this->assertEquals(3, $row['app_id']);
        $this->assertEquals(2, $row['user_id']);
        $this->assertEquals('baz', $row['name']);
        $this->assertNotEmpty($row['token']);
        $this->assertNotEmpty($row['refresh']);
        $this->assertEquals('bar', $row['scope']);
    }

    public function testDelete(): void
    {
        $response = $this->sendRequest('/consumer/token/2', 'DELETE', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::DEVELOPER_CONSUMER,
        ]);

        $body = (string) $response->getBody();
        $body = Normalizer::normalizeDate(Normalizer::normalize($body));

        $expect = <<<'JSON'
{
    "kind": "[kind]",
    "success": true,
    "message": "Token successfully deleted"
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);

        // check database
        $sql = $this->connection->createQueryBuilder()
            ->select('id', 'status')
            ->from('fusio_token')
            ->where('id = 2')
            ->getSQL();

        $row = $this->connection->fetchAssociative($sql);

        $this->assertEquals(2, $row['id']);
        $this->assertEquals(Table\Token::STATUS_DELETED, $row['status']);
    }
}
