<?php

declare(strict_types=1);

if ($argc > 2 || ($argc === 2 && $argv[1] !== '--docker')) {
    fwrite(STDERR, "Usage: php bin/bootstrap-env.php [--docker]\n");
    exit(2);
}

$root = dirname(__DIR__);
$path = $root . '/.env';
$template = file_get_contents($root . '/.env.example');
$exists = is_file($path);
$content = $exists ? file_get_contents($path) : $template;
if ($template === false || $content === false) {
    fwrite(STDERR, "Could not read the environment configuration.\n");
    exit(1);
}

$original = $content;
$eol = str_contains($content, "\r\n") ? "\r\n" : "\n";
$names = ['APP_KEY', 'JWT_SECRET'];
if ($argc === 2) {
    $docker = file_get_contents($root . '/.env.docker');
    if ($docker === false) {
        fwrite(STDERR, "Could not read .env.docker.\n");
        exit(1);
    }

    preg_match_all('/^([A-Z_][A-Z_0-9]*)=([^\r\n]*)/m', $docker, $defaults, PREG_SET_ORDER);
    foreach ($defaults as [, $name, $value]) {
        if (in_array($name, ['REDIS_PASSWORD', 'MEILI_MASTER_KEY'], true)) {
            $names[] = $name;
            continue;
        }
        if (!preg_match('/^(?:DB_|REDIS_|CACHE_DRIVER$|SESSION_DRIVER$|QUEUE_DEFAULT$|FEATURE_FLAGS_DRIVER$|SEARCH_DRIVER$|MEILISEARCH_HOST$|MAIL_)/', $name)) {
            continue;
        }

        // Switch untouched host defaults to container addresses without overwriting custom values.
        $current = assignment($content, $name);
        $example = assignment($template, $name);
        if ($current === null || ($example !== null && $current[0] === $example[0])) {
            $content = setAssignment($content, $name, $value, $current, $eol);
        }
    }
}

$generated = [];
foreach ($names as $name) {
    $current = assignment($content, $name);
    if ($current !== null && !preg_match('/^(?:""|\'\')?[ \t]*(?:#.*)?$/', $current[0])) {
        continue;
    }

    $secret = random_bytes(32);
    $value = $name === 'APP_KEY' ? 'base64:' . base64_encode($secret) : bin2hex($secret);
    if ($current !== null && ($comment = strpos($current[0], '#')) !== false) {
        $value .= ' ' . substr($current[0], $comment);
    }
    $content = setAssignment($content, $name, $value, $current, $eol);
    $generated[] = $name;
}

if (!$exists || $original !== $content) {
    $mask = umask(0077);
    $written = file_put_contents($path, $content, LOCK_EX);
    umask($mask);
    if ($written !== strlen($content)) {
        fwrite(STDERR, "Could not write .env.\n");
        exit(1);
    }
}

foreach ($generated as $name) {
    echo "Generated {$name} in .env.\n";
}
if ($argc === 2) {
    echo "Docker environment is ready. Review custom service settings before starting Compose.\n";
}

/** @return array{string, int}|null */
function assignment(string $content, string $name): ?array
{
    preg_match_all('/^[ \t]*(?:export[ \t]+)?' . preg_quote($name, '/') . '[ \t]*=[ \t]*([^\r\n]*)/m', $content, $matches, PREG_OFFSET_CAPTURE);
    return $matches[1] === [] ? null : $matches[1][array_key_last($matches[1])];
}

/** @param array{string, int}|null $current */
function setAssignment(string $content, string $name, string $value, ?array $current, string $eol): string
{
    if ($current !== null) {
        return substr_replace($content, $value, $current[1], strlen($current[0]));
    }

    $separator = $content === '' || str_ends_with($content, "\n") ? '' : $eol;
    return $content . $separator . "{$name}={$value}" . $eol;
}
