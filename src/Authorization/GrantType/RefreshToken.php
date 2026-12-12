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

namespace Fusio\Impl\Authorization\GrantType;

use DateInterval;
use Fusio\Impl\Service;
use Fusio\Impl\Table;
use PSX\Framework\Environment\IPResolver;
use PSX\Framework\OAuth2\Credentials;
use PSX\Framework\OAuth2\GrantType\RefreshTokenAbstract;
use PSX\Http\Exception\ClientErrorException;
use PSX\OAuth2\AccessToken;
use PSX\OAuth2\Exception\ErrorExceptionAbstract;
use PSX\OAuth2\Exception\InvalidClientException;
use PSX\OAuth2\Exception\InvalidRequestException;
use PSX\OAuth2\Grant;
use PSX\OAuth2\GrantInterface;

/**
 * RefreshToken
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class RefreshToken extends RefreshTokenAbstract
{
    public function __construct(
        private Service\Token $tokenService,
        private Service\System\FrameworkConfig $frameworkConfig,
        private Service\Firewall $firewallService,
        private Table\Firewall\Log $firewallLogTable,
        private IPResolver $ipResolver,
        private Table\App $appTable,
        private Table\Token $tokenTable,
        private Service\OAuth2\ClientMetadata $clientMetadata,
    ) {
    }

    public function generateAccessToken(?Credentials $credentials, GrantInterface $grant): AccessToken
    {
        // public clients have no secret, the refresh token itself is the credential
        if ($credentials === null && $grant instanceof Grant\RefreshToken && $this->isIssuedToPublicClient($grant->getRefreshToken())) {
            $credentials = new Credentials('', '');
        }

        return parent::generateAccessToken($credentials, $grant);
    }

    protected function generate(Credentials $credentials, Grant\RefreshToken $grant): AccessToken
    {
        $ip = $this->ipResolver->resolveByEnvironment();

        try {
            $this->firewallService->assertAllowed($ip, $this->frameworkConfig->getTenantId());
        } catch (ClientErrorException $e) {
            throw new InvalidRequestException($e->getMessage(), previous: $e);
        }

        try {
            $requestCount = $this->firewallLogTable->getResponseCodeCount($this->frameworkConfig->getTenantId(), $ip, new DateInterval('PT1M'));
            if ($requestCount > 10) {
                throw new InvalidRequestException('Your IP has sent to many requests please try again later');
            }

            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'n/a';
            $ip = $this->ipResolver->resolveByEnvironment();
            $name = $userAgent;

            return $this->tokenService->refresh(
                $this->frameworkConfig->getTenantId(),
                Table\Category::TYPE_AUTHORIZATION,
                $name,
                $grant->getRefreshToken(),
                $ip,
                $this->frameworkConfig->getExpireTokenInterval(),
                $this->frameworkConfig->getExpireRefreshInterval()
            );
        } catch (ClientErrorException $e) {
            $this->firewallService->handleClientErrorResponse(
                $ip,
                $e->getStatusCode(),
                $this->frameworkConfig->getTenantId()
            );

            throw new InvalidRequestException($e->getMessage(), previous: $e);
        } catch (ErrorExceptionAbstract $e) {
            $this->firewallService->handleClientErrorResponse(
                $ip,
                $e instanceof InvalidClientException ? 401 : 400,
                $this->frameworkConfig->getTenantId()
            );

            throw $e;
        }
    }

    private function isIssuedToPublicClient(string $refreshToken): bool
    {
        $token = $this->tokenTable->findOneByTenantAndRefreshToken($this->frameworkConfig->getTenantId(), $refreshToken);
        $appId = $token?->getAppId();
        if (empty($appId)) {
            return false;
        }

        $app = $this->appTable->findOneByTenantAndId($this->frameworkConfig->getTenantId(), $appId);

        return $app !== null && $this->clientMetadata->isPublicClient($app);
    }
}
