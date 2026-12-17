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

use Fusio\Impl\Service\Agent\OutputSchemaBuilder;
use Fusio\Impl\Table\Generated\OperationRow;
use Fusio\Model\Backend\DatabaseTable;
use Fusio\Model\Common\FormContainer;
use Mcp\Server\Capability\Discovery\SchemaValidator;
use PHPUnit\Framework\TestCase;
use PSX\Schema\SchemaManager;

/**
 * OutputSchemaBuilderTest
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org
 */
class OutputSchemaBuilderTest extends TestCase
{
    public function testBuildFormWithDifferentElementTypes(): void
    {
        $schema = $this->build(FormContainer::class);

        $data = json_decode('{"element":[
            {"element":"input","name":"url","title":"URL","type":"url"},
            {"element":"checkbox","name":"cache","title":"Cache"},
            {"element":"select","name":"version","title":"Version","options":[{"key":"1.1","value":"1.1"}]},
            {"element":"action","name":"action","title":"Action"}
        ]}');

        // every element must match exactly one sub type of the union
        $this->assertSame([], (new SchemaValidator())->validateAgainstJsonSchema($data, $schema));
    }

    public function testBuildPropertyAcceptsNull(): void
    {
        $schema = $this->build(DatabaseTable::class);

        $data = json_decode('{"name":"app_news","columns":[
            {"name":"id","type":"integer","length":null,"notNull":true,"autoIncrement":true,"precision":10,"scale":0,"unsigned":false,"fixed":false,"default":null,"comment":null}
        ],"primaryKey":"id","indexes":[],"foreignKeys":[]}');

        // a property which is not explicit marked as not nullable accepts null
        $this->assertSame([], (new SchemaValidator())->validateAgainstJsonSchema($data, $schema));
    }

    /**
     * @return array<string, mixed>
     */
    private function build(string $class): array
    {
        $operation = new OperationRow();
        $operation->setOutgoing('php+class://' . str_replace('\\', '.', $class));

        return (new OutputSchemaBuilder(new SchemaManager()))->build($operation);
    }
}
