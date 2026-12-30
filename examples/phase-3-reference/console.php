<?php

declare(strict_types=1);

use MonkeysLegion\Database\Contracts\ConnectionManagerInterface;
use MonkeysLegion\DI\Container;
use MonkeysLegion\Queue\Contracts\QueueInterface;
use MonkeysLegion\Queue\Worker\Worker;

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/NotifyTask.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

switch ($argv[1] ?? '') {
    case 'init':
        $password = getenv('ML_REFERENCE_PASSWORD');
        if (!$password || strlen($password) < 16 || strlen($password) > 72 || file_exists(statePath() . '/reference.sqlite')) {
            throw new RuntimeException('Use a fresh state directory and a disposable password of 16 to 72 bytes.');
        }
        mkdir(statePath() . '/sessions', 0700);
        $db = connection()->pdo();
        $db->exec((string) file_get_contents(__DIR__ . '/schema.sql'));
        $hash = password_hash($password, PASSWORD_BCRYPT);
        execute($db, 'INSERT INTO users (id,email,name,password_hash) VALUES (1,?,?,?),(2,?,?,?)',
            ['alice@example.test','Alice',$hash,'bob@example.test','Bob',$hash]);
        $db->exec("INSERT INTO teams VALUES (1,'Red'),(2,'Blue'); INSERT INTO team_members VALUES (1,1),(2,2)");
        break;
    case 'work-once':
        $queue = queue();
        Container::setInstance(new Container([
            ConnectionManagerInterface::class => databaseManager(),
            QueueInterface::class => $queue,
        ]));
        $job = $queue->pop();
        if ($job === null) {
            throw new RuntimeException('No queued task notification.');
        }
        (new Worker($queue))->process($job);
        break;
    default:
        fwrite(STDERR, "Usage: php console.php init|work-once\n");
        exit(2);
}
