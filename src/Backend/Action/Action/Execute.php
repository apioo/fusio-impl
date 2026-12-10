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

namespace Fusio\Impl\Backend\Action\Action;

use Fusio\Engine\ActionInterface;
use Fusio\Engine\ContextInterface;
use Fusio\Engine\ParametersInterface;
use Fusio\Engine\RequestInterface;
use Fusio\Impl\Service\Action;
use Fusio\Impl\Service\Test\ConnectionTransaction;
use Fusio\Impl\Service\TypeSystem\KindBuilder;
use Fusio\Model\Backend\ActionExecuteRequest;
use Fusio\Model\Backend\ActionExecuteResponse;
use Fusio\Worker\MessageException;
use PSX\Framework\Exception\Converter;
use PSX\Http\Environment\HttpResponseInterface;
use PSX\Http\Response;
use PSX\Http\Writer\WriterInterface;
use stdClass;
use Throwable;

/**
 * Execute
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
readonly class Execute implements ActionInterface
{
    private Converter $exceptionConverter;

    public function __construct(private Action\Executor $actionExecutorService, private ConnectionTransaction $connectionTransaction)
    {
        $this->exceptionConverter = new Converter(true);
    }

    public function handle(RequestInterface $request, ParametersInterface $configuration, ContextInterface $context): mixed
    {
        $body = $request->getPayload();

        assert($body instanceof ActionExecuteRequest);

        // the execution is only a test, so we start a transaction on the Fusio connection and on all configured SQL
        // connections, which the action can use, and roll back every change afterwards
        $this->connectionTransaction->beginTransaction();

        try {
            $response = $this->actionExecutorService->execute(
                $request->get('action_id'),
                $body,
                $context
            );

            if ($response instanceof HttpResponseInterface) {
                $headers = (object) $response->getHeaders();
                $body = $response->getBody();

                if ($body instanceof WriterInterface) {
                    $tempResponse = new Response();
                    $body->writeTo($tempResponse);

                    $headers = (object) $tempResponse->getHeaders();
                    $body = (string) $tempResponse->getBody();
                }

                $return = [
                    'kind' => KindBuilder::build(ActionExecuteResponse::class),
                    'statusCode' => $response->getStatusCode(),
                    'headers' => $headers,
                    'body' => $body,
                ];
            } else {
                $return = [
                    'kind' => KindBuilder::build(ActionExecuteResponse::class),
                    'statusCode' => 200,
                    'headers' => new stdClass(),
                    'body' => $response,
                ];
            }
        } catch (Throwable $e) {
            $body = $e instanceof MessageException ? $e->getPayload() : $this->exceptionConverter->convert($e);

            $return = [
                'kind' => KindBuilder::build(ActionExecuteResponse::class),
                'statusCode' => 500,
                'headers' => new stdClass(),
                'body' => $body,
            ];
        }

        $this->connectionTransaction->rollBack();

        return $return;
    }
}
