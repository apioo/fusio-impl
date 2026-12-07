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

use Fusio\Impl\Table;

/**
 * Builds an additional section for the introduction of an agent which is used as MCP prompt. Inside the Fusio backend
 * the result of an agent is applied by the frontend through an agent task, inside an MCP client there is no frontend,
 * this section tells the client how to apply the generated result through the same agent task
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class PromptInstruction
{
    public static function build(Table\Generated\AgentRow $row): ?string
    {
        if (empty($row->getAction())) {
            // the agent has no action, this means there is no result which needs to be applied
            return null;
        }

        $agentId = (string) $row->getId();

        return match ($row->getType()) {
            Table\Agent::TYPE_ACTION => self::buildText($agentId, 'The task creates a new action of the class `Fusio.Adapter.Worker.Action.WorkerPHPLocal` or, if an action with this name already exists, replaces only its code.'),
            Table\Agent::TYPE_SCHEMA => self::buildObject($agentId, 'The task converts the JSON object into a TypeSchema and creates the schema or, if a schema with this name already exists, updates it.', false),
            Table\Agent::TYPE_DATABASE => self::buildObject($agentId, 'The task creates all tables in the order of their foreign keys.', true),
            Table\Agent::TYPE_SEED => self::buildObject($agentId, 'The task inserts all rows, the rows of a table are inserted in a single transaction.', true),
            Table\Agent::TYPE_ARCHITECT => self::buildObject($agentId, 'The task executes the complete blueprint: it creates the tables, schemas, actions and operations. To generate them the task calls the Database, Schema and Action agents on the Fusio backend, this requires a configured agent connection and may take a few minutes.', true),
            default => self::buildObject($agentId, 'The task passes the JSON object to the action of the agent.', true),
        };
    }

    private static function buildText(string $agentId, string $description): string
    {
        $payload = '{"item": {"type": "text", "content": "[your complete output, starting with the first line of the output format]"}}';

        return self::buildSection($agentId, $payload, $description, false);
    }

    private static function buildObject(string $agentId, string $description, bool $connection): string
    {
        $payload = '{"item": {"type": "object", "payload": [the generated JSON object]}}';

        return self::buildSection($agentId, $payload, $description, $connection);
    }

    private static function buildSection(string $agentId, string $payload, string $description, bool $connection): string
    {
        $section = "\n\n";
        $section .= '# MCP EXECUTION' . "\n\n";
        $section .= 'This conversation runs inside an MCP client and not inside the Fusio backend, this means your output is not applied automatically. Generate the result exactly as described above and then apply it yourself:' . "\n\n";
        $section .= '1. **Preview**: Show the generated result to the user and wait for a confirmation before you change anything.' . "\n";
        $section .= '2. **Apply**: Call the tool `backend_agent_task_create` with `agent_id` "' . $agentId . '" and the `payload` ' . $payload . '. ' . $description . ' Do not create the result manually through other tools (e.g. `backend_action_create`), the task executes exactly the same logic as the Fusio backend.' . "\n";

        if ($connection) {
            $section .= '3. **Connection**: Pass the name of the connection which you have used for your research as `connection` argument, if you omit it the `System` connection is used.' . "\n";
            $section .= '4. **Result**: The task runs in the background, call `backend_agent_task_get` with `agent_id` "' . $agentId . '" and the returned task id until the status is `completed`, `failed` or `canceled`, then report the executed steps to the user.' . "\n";
        } else {
            $section .= '3. **Result**: The task runs in the background, call `backend_agent_task_get` with `agent_id` "' . $agentId . '" and the returned task id until the status is `completed`, `failed` or `canceled`, then report the executed steps to the user.' . "\n";
        }

        return $section;
    }
}
