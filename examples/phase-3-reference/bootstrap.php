<?php

declare(strict_types=1);

use MonkeysLegion\Database\Connection\ConnectionManager;
use MonkeysLegion\Queue\Driver\RedisQueue;

require dirname(__DIR__) . '/vendor/autoload.php';

function statePath(): string
{
    $path = getenv('ML_REFERENCE_STATE');
    if (!$path || !is_dir($path)) {
        throw new RuntimeException('Set ML_REFERENCE_STATE to a disposable directory.');
    }
    return $path;
}

function databaseManager(): ConnectionManager
{
    return ConnectionManager::fromArray([
        'sqlite' => ['driver' => 'sqlite', 'dsn' => ['file' => statePath() . '/reference.sqlite']],
    ]);
}

function connection(): \MonkeysLegion\Database\Contracts\ConnectionInterface
{
    $connection = databaseManager()->connection();
    $connection->pdo()->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 2000');
    return $connection;
}

function queue(): RedisQueue
{
    $port = filter_var(getenv('ML_REFERENCE_REDIS_PORT'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    if ($port === false) {
        throw new RuntimeException('Set ML_REFERENCE_REDIS_PORT for the disposable Redis instance.');
    }
    $redis = new Redis();
    $redis->connect('127.0.0.1', $port, 2);
    return new RedisQueue($redis, ['queue_prefix' => 'reference:' . hash('sha256', statePath())]);
}

function execute(PDO $db, string $sql, array $params = []): PDOStatement
{
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
