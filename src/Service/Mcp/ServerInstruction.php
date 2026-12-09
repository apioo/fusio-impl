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
use PSX\Sql\Condition;
use PSX\Sql\OrderBy;

/**
 * Builds the instructions which the MCP server sends to the client on initialization, the client adds them to the
 * context of the model. They describe what the server provides and that the model must use the rules of the Fusio
 * agents to generate actions, schemas, tables, seed data and complete APIs
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
readonly class ServerInstruction
{
    public function __construct(private Table\Agent $agentTable, private FrameworkConfig $frameworkConfig)
    {
    }

    public function build(): string
    {
        $instructions = 'This server manages a Fusio instance, an open source API management platform. The `backend_*` tools manage the instance (operations, actions, schemas, connections, apps, users, etc.), the `consumer_*` tools act as a regular user of the API and the `system_*` tools return meta information.';

        $agents = $this->getAgents();
        if (count($agents) === 0) {
            return $instructions;
        }

        $instructions .= "\n\n";
        $instructions .= 'This instance provides the following agents, each agent contains the rules for a specific use case. If a task matches the description of an agent, call `backend_agent_getIntroduction` with its `agent_id` before you start and do not rely on your own knowledge of Fusio:' . "\n\n";

        foreach ($agents as $agentId => $line) {
            $instructions .= '- "' . $agentId . '": ' . $line . "\n";
        }

        $instructions .= "\n";
        $instructions .= 'The returned introduction contains the rules for the task, follow them strictly. To modify an existing resource pass its id as `ref_id`, the introduction then contains the current state. The result is not applied automatically, show it to the user and after a confirmation apply it yourself through the fitting tools (e.g. `backend_action_create`, `backend_schema_create`, `backend_connection_database_createTable` or `backend_operation_create`).';

        return $instructions;
    }

    /**
     * @return array<int, string>
     */
    private function getAgents(): array
    {
        $condition = Condition::withAnd();
        $condition->equals(Table\Agent::COLUMN_TENANT_ID, $this->frameworkConfig->getTenantId());
        $condition->equals(Table\Agent::COLUMN_STATUS, Table\Agent::STATUS_ACTIVE);

        $result = [];
        $rows = $this->agentTable->findAll($condition, 0, 1024, Table\Generated\AgentColumn::ID, OrderBy::ASC);
        foreach ($rows as $row) {
            // the description is written for humans, we use it as is so that also custom agents are listed
            $description = trim(preg_replace('/\s+/', ' ', $row->getDescription()) ?? '');

            $result[$row->getId()] = $row->getName() . ($description !== '' ? ': ' . $description : '');
        }

        return $result;
    }
}
