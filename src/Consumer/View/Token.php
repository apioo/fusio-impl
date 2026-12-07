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

namespace Fusio\Impl\Consumer\View;

use Fusio\Engine\ContextInterface;
use Fusio\Impl\Backend\Filter\App\Token\TokenQueryFilter;
use Fusio\Impl\Backend\Filter\QueryFilter;
use Fusio\Impl\Service;
use Fusio\Impl\Table;
use Fusio\Model;
use PSX\Nested\Builder;
use PSX\Sql\Condition;
use PSX\Sql\OrderBy;
use PSX\Sql\ViewAbstract;

/**
 * Token
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class Token extends ViewAbstract
{
    public function getCollection(TokenQueryFilter $filter, ContextInterface $context): mixed
    {
        $startIndex = $filter->getStartIndex();
        $count = $filter->getCount();
        $sortBy = Table\Generated\TokenColumn::tryFrom($filter->getSortBy(Table\Generated\TokenTable::COLUMN_ID) ?? '');
        $sortOrder = $filter->getSortOrder(OrderBy::DESC);

        $condition = $filter->getCondition($this->getTable(Table\Token::class), [QueryFilter::COLUMN_SEARCH => Table\Generated\TokenColumn::NAME]);
        $condition->equals(Table\Generated\TokenTable::COLUMN_TENANT_ID, $context->getTenantId());
        $condition->equals(Table\Generated\TokenTable::COLUMN_CATEGORY_ID, $context->getUser()->getCategoryId());
        $condition->equals(Table\Generated\TokenTable::COLUMN_USER_ID, $context->getUser()->getId());
        $condition->equals(Table\Generated\TokenTable::COLUMN_STATUS, Table\Token::STATUS_ACTIVE);

        $builder = new Builder($this->connection);

        $definition = [
            'kind' => $builder->fieldValue(Service\TypeSystem\KindBuilder::build(Model\Consumer\TokenCollection::class)),
            'totalResults' => $this->getTable(Table\Token::class)->getCount($condition),
            'startIndex' => $startIndex,
            'itemsPerPage' => 16,
            'entry' => $builder->doCollection([$this->getTable(Table\Token::class), 'findAll'], [$condition, $startIndex, $count, $sortBy, $sortOrder], [
                'kind' => $builder->fieldValue(Service\TypeSystem\KindBuilder::build(Model\Consumer\Token::class)),
                'id' => Table\Generated\TokenTable::COLUMN_ID,
                'status' => Table\Generated\TokenTable::COLUMN_STATUS,
                'name' => Table\Generated\TokenTable::COLUMN_NAME,
                'scopes' => $builder->fieldCsv(Table\Generated\TokenTable::COLUMN_SCOPE),
                'ip' => Table\Generated\TokenTable::COLUMN_IP,
                'expire' => $builder->fieldCallback(Table\Generated\TokenTable::COLUMN_EXPIRE, self::formatDate(...)),
                'date' => $builder->fieldDateTime(Table\Generated\TokenTable::COLUMN_DATE),
            ]),
        ];

        return $builder->build($definition);
    }

    public function getEntity(int $tokenId, ContextInterface $context): mixed
    {
        $condition = Condition::withAnd();
        $condition->equals(Table\Generated\TokenTable::COLUMN_ID, $tokenId);
        $condition->equals(Table\Generated\TokenTable::COLUMN_TENANT_ID, $context->getTenantId());
        $condition->equals(Table\Generated\TokenTable::COLUMN_CATEGORY_ID, $context->getUser()->getCategoryId());
        $condition->equals(Table\Generated\TokenTable::COLUMN_USER_ID, $context->getUser()->getId());
        $condition->equals(Table\Generated\TokenTable::COLUMN_STATUS, Table\Plan::STATUS_ACTIVE);

        $builder = new Builder($this->connection);

        $definition = $builder->doEntity([$this->getTable(Table\Token::class), 'findOneBy'], [$condition], [
            'kind' => $builder->fieldValue(Service\TypeSystem\KindBuilder::build(Model\Consumer\Token::class)),
            'id' => Table\Generated\TokenTable::COLUMN_ID,
            'status' => Table\Generated\TokenTable::COLUMN_STATUS,
            'name' => Table\Generated\TokenTable::COLUMN_NAME,
            'scopes' => $builder->fieldCsv(Table\Generated\TokenTable::COLUMN_SCOPE),
            'ip' => Table\Generated\TokenTable::COLUMN_IP,
            'expire' => $builder->fieldCallback(Table\Generated\TokenTable::COLUMN_EXPIRE, self::formatDate(...)),
            'date' => $builder->fieldDateTime(Table\Generated\TokenTable::COLUMN_DATE),
        ]);

        return $builder->build($definition);
    }

    /**
     * The consumer sets the expire date of a token through a date input, because of this we return only the date part
     */
    private static function formatDate(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if ($value instanceof \Stringable || is_string($value)) {
            $value = (string) $value;
        } else {
            return null;
        }

        if ($value === '' || $value === '0000-00-00 00:00:00') {
            return null;
        }

        return (new \DateTimeImmutable($value))->format('Y-m-d');
    }
}
