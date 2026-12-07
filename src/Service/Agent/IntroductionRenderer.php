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

use Fusio\Engine\ContextInterface;
use Fusio\Engine\Model\Agent;
use Fusio\Engine\ProcessorInterface;
use Fusio\Engine\Request;
use Fusio\Impl\Table;
use Fusio\Model\Agent\Input;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * Renders the introduction of an agent, the introduction is a Twig template and the introduction action of the agent
 * provides the variables i.e. the available connections. It is used by the agent sender and the MCP prompts so that
 * both see the same introduction
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
readonly class IntroductionRenderer
{
    public function __construct(private ProcessorInterface $processor)
    {
    }

    /**
     * @param array<string, mixed> $arguments
     */
    public function render(Table\Generated\AgentRow $row, array $arguments, Input $input, ContextInterface $context): string
    {
        $introduction = $row->getIntroduction();

        $action = $row->getIntroductionAction();
        if (empty($action)) {
            return $introduction;
        }

        $agent = new Agent($row->getId(), $row->getName(), $row->getDescription());
        $request = new Request($arguments, $input, new Request\AgentRequestContext($agent));

        $response = $this->processor->execute($action, $request, $context, false);
        $introductionContext = $this->processor->extract($response);

        $loader = new ArrayLoader(['introduction' => $introduction]);
        $twig = new Environment($loader, ['autoescape' => false]);

        return $twig->render('introduction', $introductionContext?->getAll() ?? []);
    }
}
