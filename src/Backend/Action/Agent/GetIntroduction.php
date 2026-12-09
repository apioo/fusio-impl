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

namespace Fusio\Impl\Backend\Action\Agent;

use Fusio\Engine\ActionInterface;
use Fusio\Engine\ContextInterface;
use Fusio\Engine\ParametersInterface;
use Fusio\Engine\RequestInterface;
use Fusio\Impl\Service\Agent\IntroductionRenderer;
use Fusio\Impl\Table;
use Fusio\Model\Agent\Input;
use PSX\Http\Environment\HttpResponse;
use PSX\Http\Exception as StatusCode;

/**
 * GetIntroduction
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
readonly class GetIntroduction implements ActionInterface
{
    public function __construct(private Table\Agent $agentTable, private IntroductionRenderer $introductionRenderer)
    {
    }

    public function handle(RequestInterface $request, ParametersInterface $configuration, ContextInterface $context): mixed
    {
        $agent = $this->agentTable->findOneByIdentifier(
            $context->getTenantId(),
            $context->getUser()->getCategoryId(),
            (string) $request->get('agent_id')
        );

        if (!$agent instanceof Table\Generated\AgentRow) {
            throw new StatusCode\NotFoundException('Could not find agent');
        }

        if ($agent->getStatus() == Table\Agent::STATUS_DELETED) {
            throw new StatusCode\GoneException('Agent was deleted');
        }

        $refId = $request->get('ref_id');

        // the arguments are passed to the introduction action of the agent, i.e. the action agent loads the existing
        // action of the provided ref id
        $arguments = [
            'agentId' => $agent->getId(),
            'refId' => !empty($refId) ? (int) $refId : null,
            'chatId' => null,
        ];

        $introduction = $this->introductionRenderer->render($agent, $arguments, new Input(), $context);

        return new HttpResponse(200, ['Content-Type' => 'text/plain'], $introduction);
    }
}
