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

use Fusio\Impl\Service\Agent\InputSchemaBuilder;
use Fusio\Impl\Service\Agent\OutputSchemaBuilder;
use Fusio\Impl\Service\Agent\ToolName;
use Fusio\Impl\Service\JsonRPC\RPCInvoker;
use Fusio\Impl\Service\System\FrameworkConfig;
use Fusio\Impl\Table;
use Mcp\Server\Capability\RegistryInterface;
use Mcp\Server\Exception\ToolCallException;
use Mcp\Schema\Tool;
use Mcp\Schema\ToolAnnotations;
use PSX\Http\Exception\StatusCodeException;
use PSX\Record\Record;
use PSX\Sql\Condition;
use PSX\Sql\OrderBy;
use stdClass;

/**
 * ToolLoader
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
readonly class ToolLoader
{
    public function __construct(
        private RPCInvoker $invoker,
        private Table\Operation $operationTable,
        private InputSchemaBuilder $inputSchemaBuilder,
        private OutputSchemaBuilder $outputSchemaBuilder,
        private FrameworkConfig $frameworkConfig,
    ) {
    }

    public function load(RegistryInterface $registry): void
    {
        $condition = Condition::withAnd();
        $condition->equals(Table\Generated\OperationTable::COLUMN_TENANT_ID, $this->frameworkConfig->getTenantId());
        $condition->equals(Table\Generated\OperationTable::COLUMN_STATUS, 1);
        $condition->equals(Table\Generated\OperationTable::COLUMN_ACTIVE, 1);

        $operations = $this->operationTable->findAll($condition, 0, 1024, Table\Generated\OperationColumn::NAME, OrderBy::ASC);
        foreach ($operations as $operation) {
            $inputSchema = $this->inputSchemaBuilder->build($operation, strict: false);
            if (count($inputSchema) === 0) {
                continue;
            }

            $outputSchema = $this->outputSchemaBuilder->build($operation);

            $readOnlyHint = null;
            $destructiveHint = null;
            $idempotentHint = null;
            if ($operation->getHttpMethod() === 'GET') {
                $readOnlyHint = true;
            } elseif ($operation->getHttpMethod() === 'DELETE') {
                $destructiveHint = true;
            }

            if (in_array($operation->getHttpMethod(), ['GET', 'PUT', 'DELETE'], true)) {
                $idempotentHint = true;
            }

            $annotations = new ToolAnnotations($operation->getName(), $readOnlyHint, $destructiveHint, $idempotentHint);

            $tool = new Tool(
                name: ToolName::toToolName($operation->getName()),
                title: $operation->getName(),
                inputSchema: $inputSchema,
                description: $operation->getDescription(),
                annotations: $annotations,
                outputSchema: count($outputSchema) > 0 ? $outputSchema : null,
            );

            $registry->registerTool($tool, function (array $arguments) use ($operation) {
                $arguments = Record::fromArray($arguments);

                try {
                    $response = $this->invoker->invoke($operation, $arguments);
                } catch (StatusCodeException $e) {
                    // a client error i.e. 404 or 400 is a regular tool result which the model can react to, everything
                    // else stays an internal error so that no internal details are leaked
                    if ($e->getStatusCode() >= 400 && $e->getStatusCode() < 500) {
                        throw new ToolCallException($e->getMessage(), previous: $e);
                    }

                    throw $e;
                }

                $body = (string) $response->getBody();

                // return an object so that the SDK also provides it as structured content, we decode not into an array
                // to preserve empty objects
                $data = json_decode($body);

                return $data instanceof stdClass ? $data : $body;
            });
        }
    }
}
