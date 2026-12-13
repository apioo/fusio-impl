<?php
/*
 * Fusio - Self-Hosted API Management for Builders.
 * For the current version and information visit <https://www.fusio-project.org/>
 *
 * Copyright (c) Christoph Kappestein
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

namespace Fusio\Impl\Service\OAuth2;

use Fusio\Impl\Authorization\TokenGenerator;
use Fusio\Impl\Exception\RegistrationException;
use Fusio\Impl\Service\System\FrameworkConfig;
use Fusio\Impl\Table;
use PSX\DateTime\LocalDateTime;
use PSX\Sql\Condition;
use PSX\Sql\OrderBy;

/**
 * Dynamic client registration, every registered client is a public client which has to use PKCE
 *
 * @see https://www.rfc-editor.org/rfc/rfc7591
 */
readonly class ClientRegistration
{
    private const int MAX_REDIRECT_URIS = 10;
    private const int MAX_REGISTRATIONS_PER_HOUR = 20;

    public function __construct(
        private Table\App $appTable,
        private Table\App\Scope $appScopeTable,
        private Table\Scope $scopeTable,
        private Table\User $userTable,
        private FrameworkConfig $frameworkConfig,
        private ClientMetadata $clientMetadata,
    ) {
    }

    /**
     * @return array<string, mixed>
     * @throws RegistrationException
     */
    public function register(\stdClass $payload): array
    {
        $redirectUris = $this->getRedirectUris($payload->redirect_uris ?? null);
        $name = $this->getName($payload->client_name ?? null);
        $tenantId = $this->frameworkConfig->getTenantId();

        $this->assertRegistrationLimit($tenantId);

        $clientId = TokenGenerator::generateAppKey();

        $row = new Table\Generated\AppRow();
        $row->setTenantId($tenantId);
        $row->setUserId($this->getOwnerId($tenantId));
        $row->setStatus(Table\App::STATUS_ACTIVE);
        $row->setName($name);
        $row->setUrl($redirectUris[0]);
        $row->setParameters('');
        $row->setAppKey($clientId);
        // the column is required but the secret is never handed out
        $row->setAppSecret(TokenGenerator::generateAppSecret());
        $row->setMetadata($this->clientMetadata->encode($redirectUris));
        $row->setDate(LocalDateTime::now());
        $this->appTable->create($row);

        $this->assignScopes($tenantId, $this->appTable->getLastInsertId());

        return [
            'client_id' => $clientId,
            'client_id_issued_at' => time(),
            'client_name' => $name,
            'redirect_uris' => $redirectUris,
            'token_endpoint_auth_method' => 'none',
            'grant_types' => ['authorization_code', 'refresh_token'],
            'response_types' => ['code'],
        ];
    }

    /**
     * @return non-empty-list<string>
     */
    private function getRedirectUris(mixed $redirectUris): array
    {
        if (!is_array($redirectUris) || empty($redirectUris) || count($redirectUris) > self::MAX_REDIRECT_URIS) {
            throw new RegistrationException('invalid_redirect_uri', 'Provide between 1 and ' . self::MAX_REDIRECT_URIS . ' redirect uris');
        }

        $result = [];
        foreach ($redirectUris as $redirectUri) {
            $parts = is_string($redirectUri) && strlen($redirectUri) <= 255 && filter_var($redirectUri, FILTER_VALIDATE_URL) !== false ? parse_url($redirectUri) : false;
            $scheme = $parts['scheme'] ?? null;
            $host = $parts['host'] ?? '';

            $isAllowed = $scheme === 'https' || ($scheme === 'http' && $this->clientMetadata->isLoopbackHost($host));
            if (!$isAllowed || isset($parts['fragment']) || isset($parts['user'])) {
                throw new RegistrationException('invalid_redirect_uri', 'A redirect uri must use https or point to a loopback address');
            }

            $result[] = $redirectUri;
        }

        return $result;
    }

    private function getName(mixed $name): string
    {
        $name = is_string($name) ? trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $name)) : '';

        return $name !== '' ? mb_substr($name, 0, 64) : 'OAuth2 Client';
    }

    /**
     * The endpoint is public, so we limit the number of apps which can be created
     */
    private function assertRegistrationLimit(?string $tenantId): void
    {
        $condition = Condition::withAnd();
        $condition->equals(Table\Generated\AppTable::COLUMN_TENANT_ID, $tenantId);
        $condition->like(Table\Generated\AppTable::COLUMN_METADATA, '%"' . ClientMetadata::KEY . '"%');
        $condition->greater(Table\Generated\AppTable::COLUMN_DATE, date('Y-m-d H:i:s', time() - 3600));

        if ($this->appTable->getCount($condition) >= self::MAX_REGISTRATIONS_PER_HOUR) {
            throw new RegistrationException('invalid_client_metadata', 'Too many client registrations, please try again later', 429);
        }
    }

    /**
     * Every app needs an owner, we use the first active user which is usually the administrator
     */
    private function getOwnerId(?string $tenantId): int
    {
        $condition = Condition::withAnd();
        $condition->equals(Table\Generated\UserTable::COLUMN_TENANT_ID, $tenantId);
        $condition->equals(Table\Generated\UserTable::COLUMN_STATUS, Table\User::STATUS_ACTIVE);

        $users = $this->userTable->findAll($condition, 0, 1, Table\Generated\UserColumn::ID, OrderBy::ASC);
        $user = $users[0] ?? throw new RegistrationException('invalid_client_metadata', 'No user available');

        return $user->getId();
    }

    /**
     * The app can request every scope except the backend scopes, the user decides on consent which scopes are granted
     */
    private function assignScopes(?string $tenantId, int $appId): void
    {
        $condition = Condition::withAnd();
        $condition->equals(Table\Generated\ScopeTable::COLUMN_TENANT_ID, $tenantId);
        $condition->equals(Table\Generated\ScopeTable::COLUMN_STATUS, Table\Scope::STATUS_ACTIVE);

        foreach ($this->scopeTable->findAll($condition, 0, 1024) as $scope) {
            if ($scope->getName() === 'backend' || str_starts_with($scope->getName(), 'backend.')) {
                continue;
            }

            $row = new Table\Generated\AppScopeRow();
            $row->setAppId($appId);
            $row->setScopeId($scope->getId());
            $this->appScopeTable->create($row);
        }
    }
}
