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

namespace Fusio\Impl\Tests\System\Api\Meta;

use Fusio\Impl\Base;
use Fusio\Impl\Table;
use Fusio\Impl\Tests\DbTestCase;
use Fusio\Impl\Tests\Normalizer;

/**
 * GetAboutTest
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class GetAboutTest extends DbTestCase
{
    public function testGet(): void
    {
        $response = $this->sendRequest('/system/about', 'GET', [
            'User-Agent' => 'Fusio TestCase',
        ]);

        $version = Base::getVersion();

        $body = (string) $response->getBody();
        $body = Normalizer::normalize($body);

        $expect  = <<<JSON
{
    "kind": "[kind]",
    "apiVersion": "{$version}",
    "title": "Fusio",
    "description": "Self-Hosted API Management for Builders.",
    "paymentCurrency": "EUR",
    "categories": [
        "authorization",
        "backend",
        "consumer",
        "default",
        "system"
    ],
    "scopes": [
        "bar",
        "default",
        "foo",
        "plan_scope"
    ],
    "links": [
        {
            "rel": "root",
            "href": "http:\/\/127.0.0.1\/"
        },
        {
            "rel": "apps",
            "href": "http:\/\/127.0.0.1\/apps"
        },
        {
            "rel": "openapi",
            "href": "http:\/\/127.0.0.1\/system\/generator\/spec-openapi"
        },
        {
            "rel": "typeapi",
            "href": "http:\/\/127.0.0.1\/system\/generator\/spec-typeapi"
        },
        {
            "rel": "route",
            "href": "http:\/\/127.0.0.1\/system\/route"
        },
        {
            "rel": "health",
            "href": "http:\/\/127.0.0.1\/system\/health"
        },
        {
            "rel": "oauth2",
            "href": "http:\/\/127.0.0.1\/authorization\/token"
        },
        {
            "rel": "whoami",
            "href": "http:\/\/127.0.0.1\/authorization\/whoami"
        },
        {
            "rel": "api-catalog",
            "href": "http:\/\/127.0.0.1\/.well-known\/api-catalog"
        },
        {
            "rel": "oauth-authorization-server",
            "href": "http:\/\/127.0.0.1\/.well-known\/oauth-authorization-server"
        },
        {
            "rel": "oauth-protected-resource",
            "href": "http:\/\/127.0.0.1\/.well-known\/oauth-protected-resource"
        },
        {
            "rel": "openid-configuration",
            "href": "http:\/\/127.0.0.1\/.well-known\/openid-configuration"
        },
        {
            "rel": "security",
            "href": "http:\/\/127.0.0.1\/.well-known\/security.txt"
        },
        {
            "rel": "about",
            "href": "https:\/\/www.fusio-project.org"
        }
    ]
}
JSON;

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertJsonStringEqualsJsonString($expect, $body, $body);
    }

    public function testPost(): void
    {
        $response = $this->sendRequest('/system/about', 'POST', [
            'User-Agent' => 'Fusio TestCase',
        ], json_encode([
            'foo' => 'bar',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(404, $response->getStatusCode(), $body);
    }

    public function testPut(): void
    {
        $response = $this->sendRequest('/system/about', 'PUT', [
            'User-Agent' => 'Fusio TestCase',
        ], json_encode([
            'foo' => 'bar',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(404, $response->getStatusCode(), $body);
    }

    public function testDelete(): void
    {
        $response = $this->sendRequest('/system/about', 'DELETE', [
            'User-Agent' => 'Fusio TestCase',
        ], json_encode([
            'foo' => 'bar',
        ]));

        $body = (string) $response->getBody();

        $this->assertEquals(404, $response->getStatusCode(), $body);
    }

    public function testGetWithoutDeleted(): void
    {
        $this->connection->executeStatement('UPDATE fusio_category SET status = :status WHERE name = :name', ['status' => Table\Category::STATUS_DELETED, 'name' => 'consumer']);
        $this->connection->executeStatement('UPDATE fusio_scope SET status = :status WHERE name = :name', ['status' => Table\Scope::STATUS_DELETED, 'name' => 'foo']);

        $response = $this->sendRequest('/system/about', 'GET', [
            'User-Agent' => 'Fusio TestCase',
        ]);

        $body = (string) $response->getBody();
        $data = \json_decode($body);

        $this->assertEquals(200, $response->getStatusCode(), $body);
        $this->assertEquals(['authorization', 'backend', 'default', 'system'], $data->categories);
        $this->assertEquals(['bar', 'default', 'plan_scope'], $data->scopes);
    }
}
