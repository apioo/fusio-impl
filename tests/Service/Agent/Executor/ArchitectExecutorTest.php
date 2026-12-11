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

namespace Fusio\Impl\Tests\Service\Agent\Executor;

use Fusio\Impl\Service\Agent\Executor\ArchitectExecutor;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

/**
 * ArchitectExecutorTest
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class ArchitectExecutorTest extends TestCase
{
    /**
     * The method is private, so we call it without the constructor and its dependencies
     */
    private function resolveScope(?string $scope): string
    {
        $class = new ReflectionClass(ArchitectExecutor::class);
        $executor = $class->newInstanceWithoutConstructor();

        $method = new ReflectionMethod(ArchitectExecutor::class, 'resolveScope');

        return $method->invoke($executor, $scope);
    }

    #[DataProvider('validScopeProvider')]
    public function testResolveScope(?string $scope, string $expect): void
    {
        $this->assertSame($expect, $this->resolveScope($scope));
    }

    /**
     * @return array<string, array{?string, string}>
     */
    public static function validScopeProvider(): array
    {
        return [
            'scope of the agent' => ['guestbook', 'guestbook'],
            'underscore and hyphen' => ['todo_item-list', 'todo_item-list'],
            'upper case is lowered' => ['GuestBook', 'guestbook'],
            'whitespace is trimmed' => [' guestbook ', 'guestbook'],
            'with digits' => ['v2api', 'v2api'],
            'default scope is allowed' => ['default', 'default'],
            'missing scope uses the default scope' => [null, 'default'],
            'empty scope uses the default scope' => ['', 'default'],
            'blank scope uses the default scope' => ['  ', 'default'],
        ];
    }

    #[DataProvider('invalidScopeProvider')]
    public function testResolveScopeInvalid(string $scope, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $this->resolveScope($scope);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidScopeProvider(): array
    {
        return [
            'too short' => ['ab', 'is invalid'],
            'too long' => [str_repeat('a', 65), 'is invalid'],
            'only digits' => ['12345', 'is invalid'],
            'space' => ['guest book', 'is invalid'],
            'dot' => ['guestbook.read', 'is invalid'],
            'backend' => ['backend', 'is a system scope'],
            'consumer' => ['consumer', 'is a system scope'],
            'system' => ['system', 'is a system scope'],
            'authorization' => ['authorization', 'is a system scope'],
            'openid' => ['openid', 'is a system scope'],
            'system scope with another case' => ['Backend', 'is a system scope'],
        ];
    }
}
