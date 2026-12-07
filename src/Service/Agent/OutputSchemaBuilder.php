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

namespace Fusio\Impl\Service\Agent;

use Fusio\Impl\Framework\Schema\Scheme;
use Fusio\Impl\Table\Generated\OperationRow;
use PSX\Schema\Generator\Config;
use PSX\Schema\Generator\JsonSchema;
use PSX\Schema\SchemaManager;

/**
 * OutputSchemaBuilder
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
readonly class OutputSchemaBuilder
{
    public function __construct(private SchemaManager $schemaManager)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function build(OperationRow $operation): array
    {
        $outgoing = $operation->getOutgoing();
        if (empty($outgoing)) {
            return [];
        }

        [$scheme] = Scheme::split($outgoing);
        if ($scheme === Scheme::MIME) {
            return [];
        }

        $schema = $this->schemaManager->getSchema($outgoing);

        // we dont use the strict OpenAI schema since a response omits all properties which have a null value
        $config = new Config();
        $config->put('defs_keyword', true);
        $config->put('resolve_parent_properties', true);
        $config->put('discriminated_value_as_enum', true);
        $config->put('type_nullable', true);
        $config->put('nullable_by_default', true);

        $result = new JsonSchema($config)->toArray($schema->getDefinitions(), $schema->getRoot());

        // the MCP specification only allows an object as output schema
        return ($result['type'] ?? null) === 'object' ? $result : [];
    }
}
