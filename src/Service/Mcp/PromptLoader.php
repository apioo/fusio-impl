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

namespace Fusio\Impl\Service\Mcp;

use Fusio\Impl\Service\System\FrameworkConfig;
use Fusio\Impl\Table;
use Mcp\Capability\RegistryInterface;
use Mcp\Schema\Prompt;
use Mcp\Schema\PromptArgument;
use Mcp\Schema\Request\GetPromptRequest;
use Mcp\Server\Session\Session;
use PSX\Sql\Condition;
use PSX\Sql\OrderBy;

/**
 * PromptLoader
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
readonly class PromptLoader
{
    public function __construct(private Table\Agent $agentTable, private FrameworkConfig $frameworkConfig)
    {
    }

    public function load(RegistryInterface $registry): void
    {
        $condition = Condition::withAnd();
        $condition->equals(Table\Agent::COLUMN_TENANT_ID, $this->frameworkConfig->getTenantId());
        $condition->equals(Table\Agent::COLUMN_STATUS, Table\Agent::STATUS_ACTIVE);

        $result = $this->agentTable->findAll($condition, 0, 1024, Table\Generated\AgentColumn::NAME, OrderBy::ASC);
        foreach ($result as $row) {
            $arguments = [];
            $arguments[] = new PromptArgument('message', 'The message', true);

            $prompt = new Prompt(
                name: $row->getName(),
                title: $row->getName(),
                description: $row->getDescription(),
                arguments: $arguments
            );

            $handler = function (?string $message, Session $_session, GetPromptRequest $_request) use ($row): array {
                return [
                    ['role' => 'assistant', 'content' => $row->getIntroduction()],
                    ['role' => 'user', 'content' => $message],
                ];
            };

            $registry->registerPrompt($prompt, $handler);
        }
    }
}
