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

namespace Fusio\Impl\System\Action\Meta;

use Fusio\Engine\ActionInterface;
use Fusio\Engine\ContextInterface;
use Fusio\Engine\ParametersInterface;
use Fusio\Engine\RequestInterface;
use Fusio\Impl\Base;
use Fusio\Impl\Service;
use Fusio\Impl\Table;
use Fusio\Model;
use PSX\Sql\Condition;
use PSX\Sql\OrderBy;

/**
 * GetAbout
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
readonly class GetAbout implements ActionInterface
{
    public function __construct(
        private Service\Config $configService,
        private Service\System\FrameworkConfig $frameworkConfig,
        private Table\Category $categoryTable,
        private Table\Scope $scopeTable
    ) {
    }

    public function handle(RequestInterface $request, ParametersInterface $configuration, ContextInterface $context): mixed
    {
        return array_filter([
            'kind' => Service\TypeSystem\KindBuilder::build(Model\System\About::class),
            'apiVersion' => Base::getVersion(),
            'title' => $this->configService->getString('info_title') ?: 'Fusio',
            'description' => $this->configService->getString('info_description') ?: null,
            'termsOfService' => $this->configService->getString('info_tos') ?: null,
            'contactName' => $this->configService->getString('info_contact_name') ?: null,
            'contactUrl' => $this->configService->getString('info_contact_url') ?: null,
            'contactEmail' => $this->configService->getString('info_contact_email') ?: null,
            'licenseName' => $this->configService->getString('info_license_name') ?: null,
            'licenseUrl' => $this->configService->getString('info_license_url') ?: null,
            'paymentCurrency' => $this->configService->getString('payment_currency') ?: 'EUR',
            'categories' => $this->getCategories($context),
            'scopes' => $this->getScopes($context),
            'links' => $this->getLinks(),
        ]);
    }

    /**
     * @return list<string>
     */
    private function getCategories(ContextInterface $context): array
    {
        $condition = Condition::withAnd();
        $condition->equals(Table\Generated\CategoryTable::COLUMN_TENANT_ID, $context->getTenantId());
        $condition->equals(Table\Generated\CategoryTable::COLUMN_STATUS, Table\Category::STATUS_ACTIVE);

        $categories = $this->categoryTable->findAll($condition, 0, 1024, Table\Generated\CategoryColumn::NAME, OrderBy::ASC);

        $result = [];
        foreach ($categories as $row) {
            $result[] = $row->getName();
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    private function getScopes(ContextInterface $context): array
    {
        $defaultCategory = $this->categoryTable->findOneByTenantAndName($context->getTenantId(), 'default');
        if (!$defaultCategory instanceof Table\Generated\CategoryRow) {
            return [];
        }

        $condition = Condition::withAnd();
        $condition->equals(Table\Generated\ScopeTable::COLUMN_TENANT_ID, $context->getTenantId());
        $condition->equals(Table\Generated\ScopeTable::COLUMN_CATEGORY_ID, $defaultCategory->getId());
        $condition->equals(Table\Generated\ScopeTable::COLUMN_STATUS, Table\Scope::STATUS_ACTIVE);

        $scopes = $this->scopeTable->findAll($condition, 0, 1024, Table\Generated\ScopeColumn::NAME, OrderBy::ASC);

        $result = [];
        foreach ($scopes as $row) {
            $result[] = $row->getName();
        }

        return $result;
    }

    /**
     * @return list<array{rel: string, href: string}>
     */
    private function getLinks(): array
    {
        return [[
            'rel' => 'root',
            'href' => $this->frameworkConfig->getDispatchUrl(),
        ], [
            'rel' => 'apps',
            'href' => $this->frameworkConfig->getAppsUrl(),
        ], [
            'rel' => 'openapi',
            'href' => $this->frameworkConfig->getDispatchUrl('system', 'generator', 'spec-openapi'),
        ], [
            'rel' => 'typeapi',
            'href' => $this->frameworkConfig->getDispatchUrl('system', 'generator', 'spec-typeapi'),
        ], [
            'rel' => 'route',
            'href' => $this->frameworkConfig->getDispatchUrl('system', 'route'),
        ], [
            'rel' => 'health',
            'href' => $this->frameworkConfig->getDispatchUrl('system', 'health'),
        ], [
            'rel' => 'oauth2',
            'href' => $this->frameworkConfig->getDispatchUrl('authorization', 'token'),
        ], [
            'rel' => 'whoami',
            'href' => $this->frameworkConfig->getDispatchUrl('authorization', 'whoami'),
        ], [
            'rel' => 'api-catalog',
            'href' => $this->frameworkConfig->getDispatchUrl('.well-known', 'api-catalog'),
        ], [
            'rel' => 'oauth-authorization-server',
            'href' => $this->frameworkConfig->getDispatchUrl('.well-known', 'oauth-authorization-server'),
        ], [
            'rel' => 'oauth-protected-resource',
            'href' => $this->frameworkConfig->getDispatchUrl('.well-known', 'oauth-protected-resource'),
        ], [
            'rel' => 'openid-configuration',
            'href' => $this->frameworkConfig->getDispatchUrl('.well-known', 'openid-configuration'),
        ], [
            'rel' => 'security',
            'href' => $this->frameworkConfig->getDispatchUrl('.well-known', 'security.txt'),
        ], [
            'rel' => 'about',
            'href' => 'https://www.fusio-project.org',
        ]];
    }
}
