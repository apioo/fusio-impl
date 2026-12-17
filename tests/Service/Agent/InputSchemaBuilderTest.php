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

namespace Fusio\Impl\Tests\Service\Agent;

use Fusio\Impl\Service\Agent\InputSchemaBuilder;
use Fusio\Impl\Table\Generated\OperationRow;
use Fusio\Model\Backend\AgentTaskCreate;
use Fusio\Model\Backend\ConnectionUpdate;
use Mcp\Server\Capability\Discovery\SchemaValidator;
use PHPUnit\Framework\TestCase;
use PSX\Schema\Exception\GeneratorException;
use PSX\Schema\SchemaManager;

/**
 * InputSchemaBuilderTest
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class InputSchemaBuilderTest extends TestCase
{
    public function testBuildStrict(): void
    {
        // the strict OpenAI schema can not describe free-form maps
        $this->expectException(GeneratorException::class);

        $this->build(true);
    }

    public function testBuildNotStrictAllowsArbitraryMapKeys(): void
    {
        $schema = $this->build(false);

        $this->assertJsonStringEqualsJsonString('{}', json_encode($schema['$defs']['ConnectionConfig']['additionalProperties']));
        $this->assertEquals(['connection_id', 'payload'], $schema['required']);
    }

    public function testBuildNotStrictDiscriminatedUnion(): void
    {
        $operation = new OperationRow();
        $operation->setHttpPath('/agent/:agent_id/task');
        $operation->setIncoming('php+class://' . str_replace('\\', '.', AgentTaskCreate::class));

        $schema = (new InputSchemaBuilder(new SchemaManager()))->build($operation, false);

        // every payload must match exactly one variant of the union
        $validator = new SchemaValidator();

        $data = ['agent_id' => '1', 'payload' => ['item' => ['type' => 'text', 'content' => 'foo']]];
        $this->assertSame([], $validator->validateAgainstJsonSchema($data, $schema));

        $data = ['agent_id' => '1', 'payload' => ['item' => ['type' => 'object', 'payload' => ['foo' => 'bar']]]];
        $this->assertSame([], $validator->validateAgainstJsonSchema($data, $schema));
    }

    /**
     * @return array<string, mixed>
     */
    private function build(bool $strict): array
    {
        $operation = new OperationRow();
        $operation->setHttpPath('/connection/:connection_id');
        $operation->setIncoming('php+class://' . str_replace('\\', '.', ConnectionUpdate::class));

        return (new InputSchemaBuilder(new SchemaManager()))->build($operation, $strict);
    }
}
