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

use Fusio\Engine\Context as EngineContext;
use Fusio\Engine\ContextInterface;
use Fusio\Impl\Framework\Loader\ContextFactory;
use Fusio\Impl\Service\Agent\IntroductionRenderer;
use Fusio\Impl\Service\Security\TokenValidator;
use Fusio\Impl\Service\System\FrameworkConfig;
use Fusio\Impl\Table;
use Fusio\Model\Agent\Input;
use Fusio\Model\Agent\ItemText;
use Mcp\Capability\RegistryInterface;
use Mcp\Exception\PromptGetException;
use Mcp\Schema\Prompt;
use Mcp\Schema\PromptArgument;
use Mcp\Schema\Request\GetPromptRequest;
use Mcp\Server\Session\Session;
use PSX\Http\Exception as StatusCode;
use PSX\Sql\Condition;
use PSX\Sql\OrderBy;

/**
 * Registers every active agent as MCP prompt. The introduction of the agent is rendered with the same variables as
 * inside the Fusio backend and contains an additional section which describes how the client applies the result
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
readonly class PromptLoader
{
    /**
     * The operation which is used to authorize a prompt, a user which can get a prompt must be able to submit an agent
     * message
     */
    private const string OPERATION = 'backend.agent.message.submit';

    public function __construct(
        private Table\Agent $agentTable,
        private Table\Action $actionTable,
        private Table\Schema $schemaTable,
        private Table\Operation $operationTable,
        private IntroductionRenderer $introductionRenderer,
        private PromptInstruction $promptInstruction,
        private TokenValidator $tokenValidator,
        private ContextFactory $contextFactory,
        private FrameworkConfig $frameworkConfig,
    ) {
    }

    public function load(RegistryInterface $registry): void
    {
        $condition = Condition::withAnd();
        $condition->equals(Table\Agent::COLUMN_TENANT_ID, $this->frameworkConfig->getTenantId());
        $condition->equals(Table\Agent::COLUMN_STATUS, Table\Agent::STATUS_ACTIVE);

        $result = $this->agentTable->findAll($condition, 0, 1024, Table\Generated\AgentColumn::NAME, OrderBy::ASC);
        foreach ($result as $row) {
            $prompt = new Prompt(
                name: $row->getName(),
                title: $row->getName(),
                description: $row->getDescription(),
                arguments: $this->getArguments($row),
            );

            $handler = function (?string $message, ?string $ref = null, ?Session $_session = null, ?GetPromptRequest $_request = null) use ($row): array {
                $message = (string) $message;

                try {
                    $introduction = $this->buildIntroduction($row, $message, $ref);
                } catch (StatusCode\StatusCodeException $e) {
                    // the SDK only forwards the message of a prompt exception to the client
                    throw new PromptGetException($e->getMessage(), $e->getStatusCode(), $e);
                }

                return [
                    ['role' => 'assistant', 'content' => $introduction],
                    ['role' => 'user', 'content' => $message],
                ];
            };

            $registry->registerPrompt($prompt, $handler);
        }
    }

    /**
     * @return list<PromptArgument>
     */
    private function getArguments(Table\Generated\AgentRow $row): array
    {
        $arguments = [];
        $arguments[] = new PromptArgument('message', 'The message', true);

        if ($row->getType() === Table\Agent::TYPE_ACTION) {
            $arguments[] = new PromptArgument('ref', 'Optional name or id of an existing action which should be modified', false);
        } elseif ($row->getType() === Table\Agent::TYPE_SCHEMA) {
            $arguments[] = new PromptArgument('ref', 'Optional name or id of an existing schema which should be modified', false);
        }

        return $arguments;
    }

    private function buildIntroduction(Table\Generated\AgentRow $row, string $message, ?string $ref): string
    {
        $context = $this->newContext();

        $arguments = [
            'agentId' => $row->getId(),
            'refId' => $this->resolveRefId($row, $ref, $context),
            'chatId' => null,
        ];

        $item = new ItemText();
        $item->setType('text');
        $item->setContent($message);

        $input = new Input();
        $input->setItem($item);

        $introduction = $this->introductionRenderer->render($row, $arguments, $input, $context);

        return $introduction . ($this->promptInstruction->build($row) ?? '');
    }

    /**
     * The introduction action requires an engine context, we authorize the access token of the MCP session against the
     * agent operation like it is done for a tool call
     */
    private function newContext(): ContextInterface
    {
        $operation = $this->operationTable->findOneByTenantAndName($this->frameworkConfig->getTenantId(), null, self::OPERATION);
        if (!$operation instanceof Table\Generated\OperationRow) {
            throw new StatusCode\InternalServerErrorException('Could not find operation ' . self::OPERATION);
        }

        $context = $this->contextFactory->getActive();
        $context->setOperation($operation);

        $this->tokenValidator->assertAuthorization($context->getAuthorization(), $context);

        $baseUrl = $this->frameworkConfig->getDispatchUrl();

        return new EngineContext($operation->getId(), $baseUrl, $context->getApp(), $context->getUser(), $this->frameworkConfig->getTenantId());
    }

    private function resolveRefId(Table\Generated\AgentRow $row, ?string $ref, ContextInterface $context): ?int
    {
        if (empty($ref)) {
            return null;
        }

        $categoryId = $context->getUser()->getCategoryId();

        if ($row->getType() === Table\Agent::TYPE_ACTION) {
            $existing = $this->actionTable->findOneByIdentifier($context->getTenantId(), $categoryId, $ref);
            if (!$existing instanceof Table\Generated\ActionRow || $existing->getStatus() !== Table\Action::STATUS_ACTIVE) {
                throw new StatusCode\NotFoundException('Provided action does not exist');
            }

            return $existing->getId();
        } elseif ($row->getType() === Table\Agent::TYPE_SCHEMA) {
            $existing = $this->schemaTable->findOneByIdentifier($context->getTenantId(), $categoryId, $ref);
            if (!$existing instanceof Table\Generated\SchemaRow || $existing->getStatus() !== Table\Schema::STATUS_ACTIVE) {
                throw new StatusCode\NotFoundException('Provided schema does not exist');
            }

            return $existing->getId();
        }

        return null;
    }
}
