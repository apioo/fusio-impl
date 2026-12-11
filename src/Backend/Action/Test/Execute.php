<?php

namespace Fusio\Impl\Backend\Action\Test;

use Fusio\Engine\ActionInterface;
use Fusio\Engine\ContextInterface;
use Fusio\Engine\ParametersInterface;
use Fusio\Engine\RequestInterface;
use Fusio\Impl\Backend\View;
use Fusio\Impl\Service;
use Fusio\Impl\Service\System\ContextFactory;

/**
 * Executes a single test and returns the test with the result
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
readonly class Execute implements ActionInterface
{
    public function __construct(private Service\Test $testService, private View\Test $view, private ContextFactory $contextFactory)
    {
    }

    public function handle(RequestInterface $request, ParametersInterface $configuration, ContextInterface $context): mixed
    {
        $id = $this->testService->execute(
            $request->get('test_id'),
            $this->contextFactory->newActionContext($context)
        );

        return $this->view->getEntity('' . $id, $context);
    }
}
