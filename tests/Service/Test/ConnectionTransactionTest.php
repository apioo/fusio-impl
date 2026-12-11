<?php

namespace Fusio\Impl\Tests\Service\Test;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Fusio\Engine\Connector;
use Fusio\Engine\Exception\ConnectionNotFoundException;
use Fusio\Engine\Model\Connection as ConnectionModel;
use Fusio\Engine\Repository\ConnectionInterface;
use Fusio\Impl\Service\Test\ConnectionTransaction;
use PHPUnit\Framework\TestCase;

class ConnectionTransactionTest extends TestCase
{
    public function testRollBack(): void
    {
        $fusio = $this->newConnection();
        $sql = $this->newConnection();

        $transaction = new ConnectionTransaction(
            $this->newRepository(),
            $this->newConnector(['Sql' => $sql, 'Broken' => new ConnectionNotFoundException('Broken'), 'Http' => new \stdClass()]),
            $fusio
        );

        $transaction->beginTransaction();

        $this->assertTrue($fusio->isTransactionActive());
        $this->assertTrue($sql->isTransactionActive());

        $fusio->insert('app_test', ['title' => 'foo']);
        $sql->insert('app_test', ['title' => 'bar']);

        $transaction->rollBack();

        $this->assertFalse($fusio->isTransactionActive());
        $this->assertFalse($sql->isTransactionActive());
        $this->assertEquals(0, $fusio->fetchOne('SELECT COUNT(*) FROM app_test'));
        $this->assertEquals(0, $sql->fetchOne('SELECT COUNT(*) FROM app_test'));
    }

    public function testRollBackTransactionAlreadyClosed(): void
    {
        $fusio = $this->newConnection();
        $sql = $this->newConnection();

        $transaction = new ConnectionTransaction(
            $this->newRepository(),
            $this->newConnector(['Sql' => $sql]),
            $fusio
        );

        $transaction->beginTransaction();

        // the action has closed the transaction on its own
        $sql->rollBack();

        $transaction->rollBack();

        $this->assertFalse($fusio->isTransactionActive());
        $this->assertFalse($sql->isTransactionActive());
    }

    private function newConnection(): Connection
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $connection->executeStatement('CREATE TABLE app_test (id INTEGER PRIMARY KEY AUTOINCREMENT, title VARCHAR(64))');

        return $connection;
    }

    private function newRepository(): ConnectionInterface
    {
        $repository = $this->createStub(ConnectionInterface::class);
        $repository->method('getAll')->willReturn([
            new ConnectionModel(2, 'Sql', 'Sql', []),
            new ConnectionModel(3, 'Broken', 'Broken', []),
            new ConnectionModel(4, 'Http', 'Http', []),
        ]);

        return $repository;
    }

    /**
     * @param array<string, mixed> $instances
     */
    private function newConnector(array $instances): Connector
    {
        $ids = [2 => 'Sql', 3 => 'Broken', 4 => 'Http'];

        $connector = $this->createStub(Connector::class);
        $connector->method('getConnection')->willReturnCallback(function (string|int $id) use ($ids, $instances): mixed {
            $instance = $instances[$ids[$id] ?? $id] ?? null;
            if ($instance instanceof \Throwable) {
                throw $instance;
            }

            return $instance;
        });

        return $connector;
    }
}
