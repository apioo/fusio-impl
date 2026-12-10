<?php

namespace Fusio\Impl\Backend\Action\Action;

use Fusio\Engine\ActionInterface;
use Fusio\Engine\ContextInterface;
use Fusio\Engine\ParametersInterface;
use Fusio\Engine\RequestInterface;
use Fusio\Impl\Service\Action;
use Fusio\Impl\Service\System\ContextFactory;
use Fusio\Impl\Service\TypeSystem\KindBuilder;
use Fusio\Model\Backend\ActionCreate;
use Fusio\Model\Common\Message;

/**
 * Validates an action config without storing it, an invalid config returns a 400 with all violations
 *
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
readonly class Validate implements ActionInterface
{
    public function __construct(private Action $actionService, private ContextFactory $contextFactory)
    {
    }

    public function handle(RequestInterface $request, ParametersInterface $configuration, ContextInterface $context): mixed
    {
        $body = $request->getPayload();

        assert($body instanceof ActionCreate);

        $this->actionService->validate(
            $body,
            $this->contextFactory->newActionContext($context)
        );

        return [
            'kind' => KindBuilder::build(Message::class),
            'success' => true,
            'message' => 'Action config is valid',
        ];
    }
}
