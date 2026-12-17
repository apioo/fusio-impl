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

use Closure;
use Mcp\Server\Capability\Registry\ElementReference;
use Mcp\Server\Capability\Registry\ReferenceHandlerInterface;
use Mcp\Server\Capability\Registry\ToolReference;
use Mcp\Server\Exception\InvalidArgumentException;

/**
 * ReferenceHandler
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class ReferenceHandler implements ReferenceHandlerInterface
{
    public function handle(ElementReference $reference, array $arguments): mixed
    {
        if (!$reference->handler instanceof Closure) {
            throw new InvalidArgumentException('Provided an invalid reference');
        }

        if ($reference instanceof ToolReference) {
            // tool handlers receive all tool arguments as a single array, without the internal entries of the SDK
            unset($arguments['_session'], $arguments['_request']);

            return call_user_func($reference->handler, $arguments);
        }

        // prompt handlers declare their parameters by name, including $_session and $_request
        return call_user_func_array($reference->handler, $arguments);
    }
}
