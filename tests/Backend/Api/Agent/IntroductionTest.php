<?php

namespace Fusio\Impl\Tests\Backend\Api\Agent;

use Fusio\Impl\Tests\Authorization;
use Fusio\Impl\Tests\DbTestCase;
use Fusio\Impl\Tests\Fixture;

/**
 * IntroductionTest
 */
class IntroductionTest extends DbTestCase
{
    public function testGet(): void
    {
        $id = Fixture::getReference('fusio_agent', 'agent-test')->resolve($this->connection);

        $body = $this->getIntroduction((string) $id, 200);

        // the introduction is rendered with the values of the introduction action
        $this->assertSame('A test agent which always return "Hello World"', $body);
    }

    public function testGetAction(): void
    {
        $body = $this->getIntroduction('Fusio-Action', 200);

        $this->assertStringNotContainsString('{%', $body);
        $this->assertStringNotContainsString('{{', $body);
        $this->assertStringContainsString('# CONFIGURED CONNECTIONS', $body);
        $this->assertStringContainsString('`System`: `Fusio.Impl.Connection.System`', $body);
        $this->assertStringNotContainsString('# EXISTING ACTION', $body);
    }

    public function testGetActionWithReference(): void
    {
        $actionId = Fixture::getReference('fusio_action', 'PHP-Local')->resolve($this->connection);

        $body = $this->getIntroduction('Fusio-Action', 200, (string) $actionId);

        $this->assertStringContainsString('# EXISTING ACTION', $body);
        $this->assertStringContainsString('Name: PHP-Local', $body);
    }

    public function testGetActionWithInvalidReference(): void
    {
        // the introduction action ignores an unknown reference
        $body = $this->getIntroduction('Fusio-Action', 200, '9999');

        $this->assertStringNotContainsString('# EXISTING ACTION', $body);
    }

    public function testGetArchitect(): void
    {
        $body = $this->getIntroduction('Fusio-Architect', 200);

        $this->assertStringNotContainsString('{%', $body);
        $this->assertStringNotContainsString('{{', $body);
        $this->assertStringContainsString('# CURRENT INSTANCE', $body);
        $this->assertStringContainsString('`System`: `Fusio.Impl.Connection.System`', $body);
    }

    public function testGetNotFound(): void
    {
        $body = $this->getIntroduction('9999', 404);

        $this->assertStringContainsString('Could not find agent', $body);
    }

    private function getIntroduction(string $agentId, int $expectedStatusCode, ?string $refId = null): string
    {
        $uri = '/backend/agent/' . $agentId . '/introduction';
        if ($refId !== null) {
            $uri .= '?ref_id=' . $refId;
        }

        $response = $this->sendRequest($uri, 'GET', [
            'User-Agent'    => 'Fusio TestCase',
            'Authorization' => Authorization::BACKEND_ADMINISTRATOR,
        ]);

        $body = (string) $response->getBody();

        $this->assertEquals($expectedStatusCode, $response->getStatusCode(), $body);

        return $body;
    }
}
