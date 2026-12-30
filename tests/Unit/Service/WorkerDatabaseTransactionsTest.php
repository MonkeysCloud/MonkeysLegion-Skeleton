<?php

declare(strict_types=1);

namespace Tests\Unit\Service;

use App\Service\WorkerDatabaseTransactions;
use LogicException;
use MonkeysLegion\Database\Connection\ConnectionManager;
use MonkeysLegion\Database\Contracts\ConnectionEventDispatcherInterface;
use MonkeysLegion\Framework\Runtime\TransactionGuard;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class WorkerDatabaseTransactionsTest extends TestCase
{
    public function testItPreservesEventsAndMonitorsReusedConnectionsWithoutOpeningIdleOnes(): void
    {
        $manager = $this->manager();
        $idle = $manager->write('idle');
        $delegate = $this->createMock(ConnectionEventDispatcherInterface::class);
        $delegate->expects($this->once())->method('onConnected');
        $delegate->expects($this->once())->method('onDisconnected');
        $manager->eventDispatcher = $delegate;
        $observer = WorkerDatabaseTransactions::attach($manager);
        $pdo = $manager->write()->pdo();
        $guard = new TransactionGuard();

        $observer->enlistOpened($guard);
        $guard->reset();
        self::assertFalse($idle->isConnected());

        $pdo->beginTransaction();
        $observer->enlistOpened($guard);
        try {
            $guard->reset();
            self::fail('An unfinished transaction must reject the request.');
        } catch (RuntimeException $error) {
            self::assertStringContainsString('unfinished or unverifiable', $error->getMessage());
            self::assertFalse($pdo->inTransaction());
        }
        $manager->disconnect();
    }

    public function testItRefusesToAttachAfterConnectionsHaveOpened(): void
    {
        $manager = $this->manager();
        $manager->write()->pdo();

        $this->expectException(LogicException::class);
        WorkerDatabaseTransactions::attach($manager);
    }

    private function manager(): ConnectionManager
    {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('PDO SQLite is required.');
        }

        return ConnectionManager::fromArray([
            'main' => ['driver' => 'sqlite', 'memory' => true],
            'idle' => ['driver' => 'sqlite', 'memory' => true],
        ]);
    }
}
