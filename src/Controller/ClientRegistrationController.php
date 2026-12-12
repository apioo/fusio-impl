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

namespace Fusio\Impl\Controller;

use Fusio\Impl\Exception\RegistrationException;
use Fusio\Impl\Service\OAuth2\ClientRegistration;
use Fusio\Impl\Service\System\FrameworkConfig;
use PSX\Api\Attribute\Incoming;
use PSX\Api\Attribute\Path;
use PSX\Api\Attribute\Post;
use PSX\Api\Model\Passthru;
use PSX\Framework\Controller\ControllerAbstract;
use PSX\Http\Environment\HttpResponse;
use PSX\Http\Exception\ServiceUnavailableException;

/**
 * ClientRegistrationController
 */
class ClientRegistrationController extends ControllerAbstract
{
    public function __construct(
        private readonly ClientRegistration $clientRegistration,
        private readonly FrameworkConfig $frameworkConfig,
    ) {
    }

    public function getPreFilter(): array
    {
        return [
            ...parent::getPreFilter(),
            Filter\Tenant::class,
            Filter\Firewall::class,
        ];
    }

    #[Post]
    #[Path('/authorization/register')]
    #[Incoming(schema: Passthru::class)]
    public function register(\stdClass $payload): HttpResponse
    {
        if (!$this->frameworkConfig->isMCPEnabled()) {
            throw new ServiceUnavailableException('MCP service is not enabled');
        }

        try {
            return new HttpResponse(201, ['Cache-Control' => 'no-store'], $this->clientRegistration->register($payload));
        } catch (RegistrationException $e) {
            return new HttpResponse($e->getStatusCode(), ['Cache-Control' => 'no-store'], [
                'error' => $e->getError(),
                'error_description' => $e->getMessage(),
            ]);
        }
    }
}
