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

namespace Fusio\Impl\Service\Security;

use Fusio\Impl\Framework\Loader\ContextFactory;
use Fusio\Impl\Framework\Loader\ContextPropertyNotSetException;
use Fusio\Impl\Table;
use PSX\Http\Exception as StatusCode;

/**
 * Provides the scopes of the access token which makes the current request. A token can be granted to a third party app
 * with fewer scopes than the user account holds, so it is not enough to check the scopes of the user, otherwise the app
 * could give itself all scopes of the user
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
readonly class CallerScope
{
    /**
     * Scope which every token and app receives automatically
     */
    private const string SCOPE_AUTHORIZATION = 'authorization';

    public function __construct(
        private ContextFactory $contextFactory,
        private Table\User\Scope $userScopeTable
    ) {
    }

    /**
     * Returns only those scopes which the calling token holds
     *
     * @param array<string> $scopes
     * @return list<string>
     */
    public function filter(array $scopes): array
    {
        $allowed = [...$this->getScopes(), self::SCOPE_AUTHORIZATION];

        return array_values(array_intersect($scopes, $allowed));
    }

    /**
     * @param array<string> $scopes
     */
    public function covers(array $scopes): bool
    {
        return count($this->filter($scopes)) === count($scopes);
    }

    /**
     * Ensures that the calling token holds all scopes of the user account. This is required for actions which can be
     * used to obtain more scopes, like changing the email address or authorizing an app
     */
    public function assertFullAccess(?string $tenantId, int $userId): void
    {
        $userScopes = Table\Scope::getNames($this->userScopeTable->getAvailableScopes($tenantId, $userId));

        if ($this->getScopes() === [] || !$this->covers($userScopes)) {
            throw new StatusCode\ForbiddenException('This action requires an access token which holds all scopes of your account');
        }
    }

    /**
     * @return array<string>
     */
    private function getScopes(): array
    {
        try {
            return $this->contextFactory->getActive()->getToken()->getScopes();
        } catch (ContextPropertyNotSetException) {
            return [];
        }
    }
}
