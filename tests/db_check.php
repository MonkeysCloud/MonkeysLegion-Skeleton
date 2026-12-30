<?php

declare(strict_types=1);

use MonkeysLegion\Database\Contracts\ConnectionManagerInterface;
use MonkeysLegion\DI\Container;

/** @var Container $container */
$container = require dirname(__DIR__) . '/bootstrap.php';
$manager = $container->get(ConnectionManagerInterface::class);
if (!$manager instanceof ConnectionManagerInterface) {
    throw new RuntimeException('No database connection manager configured.');
}

$result = $manager->connection()->pdo()->query('SELECT 1');
if ($result === false || (string) $result->fetchColumn() !== '1') {
    fwrite(STDERR, "Database connectivity check failed.\n");
    exit(1);
}

echo "Database connection is ready.\n";
