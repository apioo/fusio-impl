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

namespace Fusio\Impl\Service\Webhook;

use Fusio\Impl\Service\Tenant\UsageLimiter;
use Fusio\Impl\Table;
use Fusio\Model\Backend\Webhook;
use PSX\Http\Exception as StatusCode;

/**
 * Validator
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
readonly class Validator
{
    /**
     * Hosts which are not allowed as webhook endpoint (loopback and cloud metadata services). Hosts ending with
     * ".localhost" are blocked too. The hosts are matched literally and are not resolved
     */
    private const array BLOCKED_HOSTS = [
        'localhost',
        'localhost.localdomain',
        'ip6-localhost',
        'ip6-loopback',
        '127.0.0.1',
        '0.0.0.0',
        '::1',
        '::',
        '::ffff:127.0.0.1',
        'host.docker.internal',
        'gateway.docker.internal',
        'metadata',
        'metadata.google.internal',
        '169.254.169.254',
        '169.254.170.2',
        'fd00:ec2::254',
        '100.100.100.200',
        '168.63.129.16',
        '192.0.0.192',
    ];

    public function __construct(
        private Table\Event $eventTable,
        private Table\User $userTable,
        private UsageLimiter $usageLimiter
    ) {
    }

    public function assert(Webhook $webhook, ?string $tenantId, ?Table\Generated\WebhookRow $existing = null): void
    {
        $this->usageLimiter->assertWebhookCount($tenantId);

        $eventId = $webhook->getEventId();
        if ($eventId !== null) {
            $this->assertEvent($eventId, $tenantId);
        } else {
            if ($existing === null) {
                throw new StatusCode\BadRequestException('Webhook event must not be empty');
            }
        }

        $userId = $webhook->getUserId();
        if ($userId !== null) {
            $this->assertUser($userId, $tenantId);
        } else {
            if ($existing === null) {
                throw new StatusCode\BadRequestException('Webhook user must not be empty');
            }
        }

        $this->assertUrl($webhook->getEndpoint());
    }

    private function assertEvent(int $eventId, ?string $tenantId): void
    {
        $event = $this->eventTable->findOneByTenantAndId($tenantId, null, $eventId);
        if (empty($event)) {
            throw new StatusCode\BadRequestException('Webhook event does not exist');
        }
    }

    private function assertUser(int $userId, ?string $tenantId): void
    {
        $user = $this->userTable->findOneByTenantAndId($tenantId, $userId);
        if (empty($user)) {
            throw new StatusCode\BadRequestException('Webhook user does not exist');
        }
    }

    private function assertUrl(?string $url): void
    {
        if (empty($url)) {
            throw new StatusCode\BadRequestException('Webhook endpoint must contain a value');
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new StatusCode\BadRequestException('Webhook endpoint must be a valid url');
        }

        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['host']) || empty($parts['scheme'])) {
            throw new StatusCode\BadRequestException('Webhook endpoint must be a valid url');
        }

        if (!in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            throw new StatusCode\BadRequestException('Webhook endpoint must use the http or https scheme');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new StatusCode\BadRequestException('Webhook endpoint must not contain credentials');
        }

        $host = strtolower(rtrim(trim($parts['host'], '[]'), '.'));
        if (in_array($host, self::BLOCKED_HOSTS, true) || str_ends_with($host, '.localhost')) {
            throw new StatusCode\BadRequestException('Webhook endpoint must not point to a loopback or metadata address');
        }
    }
}
