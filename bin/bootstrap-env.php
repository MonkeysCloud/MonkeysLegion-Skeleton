<?php

declare(strict_types=1);

$envFile = dirname(__DIR__) . '/.env';

if (!is_file($envFile) && !copy($envFile . '.example', $envFile)) {
    fwrite(STDERR, "Could not create .env.\n");
    exit(1);
}

$content = file_get_contents($envFile);
if ($content === false) {
    fwrite(STDERR, "Could not read .env.\n");
    exit(1);
}

if (preg_match('/^APP_KEY[ \t]*=[ \t]*([^\r\n]*)/m', $content, $match) && trim($match[1], " \t\"'") !== '') {
    exit(0);
}

$key = 'APP_KEY=base64:' . base64_encode(random_bytes(32));
$updated = isset($match[0])
    ? preg_replace('/^APP_KEY[ \t]*=[^\r\n]*/m', $key, $content, 1)
    : rtrim($content, "\r\n") . "\n{$key}\n";

if ($updated === null || file_put_contents($envFile, $updated, LOCK_EX) === false) {
    fwrite(STDERR, "Could not write the application key to .env.\n");
    exit(1);
}

echo "Generated APP_KEY in .env.\n";
