<?php

declare(strict_types=1);

namespace App\Service;

use LogicException;
use MonkeysLegion\Database\Connection\ConnectionManager;
use MonkeysLegion\Database\Contracts\ConnectionEventDispatcherInterface;
use MonkeysLegion\Database\Contracts\ConnectionInterface;
use MonkeysLegion\Framework\Runtime\TransactionGuard;
use PDO;
use Throwable;
use WeakMap;

/** Observe opened PDO handles without resolving unused lazy connections. */
final class WorkerDatabaseTransactions implements ConnectionEventDispatcherInterface
{
    /** @var WeakMap<PDO, true> */
    private readonly WeakMap $opened;

    private function __construct(private readonly ?ConnectionEventDispatcherInterface $delegate)
    {
        $this->opened = new WeakMap();
    }

    public static function attach(ConnectionManager $manager): self
    {
        foreach ($manager->stats() as $stats) {
            if ($stats->active > 0) {
                throw new LogicException(
                    'Worker transaction monitoring must be installed before managed connections open.',
                );
            }
        }

        $observer = new self($manager->eventDispatcher);
        $manager->eventDispatcher = $observer;

        return $observer;
    }

    public function enlistOpened(TransactionGuard $guard): void
    {
        foreach ($this->opened as $pdo => $_) {
            $guard->enlist($pdo);
        }
    }

    public function onConnected(ConnectionInterface $connection): void
    {
        // Connection emits this event after creating the PDO handle.
        $this->opened[$connection->pdo()] = true;
        $this->delegate?->onConnected($connection);
    }

    public function onDisconnected(ConnectionInterface $connection): void
    {
        // A caller may still hold the old PDO; retain weak observation until it is released.
        $this->delegate?->onDisconnected($connection);
    }

    public function onError(ConnectionInterface $connection, Throwable $error): void
    {
        $this->delegate?->onError($connection, $error);
    }

    public function onQueryExecuted(
        ConnectionInterface $connection,
        string $sql,
        array $params,
        float $durationMs,
    ): void {
        $this->delegate?->onQueryExecuted($connection, $sql, $params, $durationMs);
    }
}
