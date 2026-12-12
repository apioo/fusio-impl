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

namespace Fusio\Impl\Controller;

use Fusio\Impl\Framework\Loader\ContextFactory;
use Fusio\Impl\Service\Mcp;
use Fusio\Impl\Service\Security\TokenValidator;
use Fusio\Impl\Service\System\FrameworkConfig;
use Mcp\Server\Transport\Http\Middleware\CorsMiddleware;
use Mcp\Server\Transport\Http\Middleware\DnsRebindingProtectionMiddleware;
use Mcp\Server\Transport\StreamableHttpTransport;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Log\LoggerInterface;
use PSX\Api\Attribute\Delete;
use PSX\Api\Attribute\Get;
use PSX\Api\Attribute\Incoming;
use PSX\Api\Attribute\Outgoing;
use PSX\Api\Attribute\Path;
use PSX\Api\Attribute\Post;
use PSX\Framework\Controller\ControllerAbstract;
use PSX\Http\Exception\ServiceUnavailableException;
use PSX\Http\FilterChainInterface;
use PSX\Http\FilterInterface;
use PSX\Http\PsrFactory;
use PSX\Http\RequestInterface;
use PSX\Http\ResponseInterface;
use PSX\Schema\ContentType;

/**
 * McpController
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class McpController extends ControllerAbstract implements FilterInterface
{
    public function __construct(
        private readonly Mcp $mcp,
        private readonly LoggerInterface $logger,
        private readonly PsrFactory $psrFactory,
        private readonly FrameworkConfig $frameworkConfig,
        private readonly TokenValidator $tokenValidator,
        private readonly ContextFactory $contextFactory,
    ) {
    }

    public function getPreFilter(): array
    {
        $filter = parent::getPreFilter();
        $filter[] = Filter\Tenant::class;
        $filter[] = Filter\Firewall::class;

        return $filter;
    }

    #[Get]
    #[Path('/mcp')]
    #[Outgoing(200, ContentType::JSON)]
    public function get(): void
    {
    }

    #[Post]
    #[Path('/mcp')]
    #[Incoming(ContentType::JSON)]
    #[Outgoing(200, ContentType::JSON)]
    public function post(): void
    {
    }

    #[Delete]
    #[Path('/mcp')]
    #[Outgoing(200, ContentType::JSON)]
    public function delete(): void
    {
    }

    public function handle(RequestInterface $request, ResponseInterface $response, FilterChainInterface $filterChain): void
    {
        if (!$this->frameworkConfig->isMCPEnabled()) {
            throw new ServiceUnavailableException('MCP service is not enabled');
        }

        // the 401 response points the client to the resource metadata from where it starts the OAuth2 flow
        $this->tokenValidator->assertValidToken(
            $this->contextFactory->getActive()->getAuthorization(),
            $this->frameworkConfig->getDispatchUrl('.well-known', 'oauth-protected-resource', 'mcp')
        );

        $factory = new Psr17Factory();
        $transport = new StreamableHttpTransport($this->psrFactory->toPsrServerRequest($request), $factory, $factory, $this->logger, $this->getMiddleware());

        $server = $this->mcp->build();

        $psrResponse = $server->run($transport);

        $response->setStatus($psrResponse->getStatusCode());
        $response->setHeaders($psrResponse->getHeaders());
        $response->setBody($psrResponse->getBody());

        $filterChain->handle($request, $response);
    }

    /**
     * By default the SDK only accepts localhost as host header, so we need to also allow the host of this instance
     *
     * @return list<MiddlewareInterface>
     */
    private function getMiddleware(): array
    {
        $allowedHosts = ['localhost', '127.0.0.1', '[::1]'];

        $host = parse_url($this->frameworkConfig->getUrl(), PHP_URL_HOST);
        if (!empty($host)) {
            $allowedHosts[] = $host;
        }

        return [
            new CorsMiddleware(),
            new DnsRebindingProtectionMiddleware($allowedHosts),
        ];
    }
}
