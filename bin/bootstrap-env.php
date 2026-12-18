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

$generated = [];
$lineEnding = str_contains($content, "\r\n") ? "\r\n" : "\n";
foreach (['APP_KEY', 'JWT_SECRET'] as $name) {
    $pattern = '/^[ \t]*(?:export[ \t]+)?' . $name . '[ \t]*=[ \t]*([^\r\n]*)/m';
    $found = preg_match($pattern, $content, $match, PREG_OFFSET_CAPTURE) === 1;
    // An empty assignment may be quoted or followed by a comment.
    if ($found && !preg_match('/^(?:""|\'\')?[ \t]*(?:#.*)?$/', $match[1][0])) {
        continue;
    }

    $secret = random_bytes(32);
    $value = $name === 'APP_KEY' ? 'base64:' . base64_encode($secret) : bin2hex($secret);
    if ($found) {
        [$assignment, $offset] = $match[1];
        // Replace the empty value itself, but retain any trailing comment.
        $comment = strpos($assignment, '#');
        $replacement = $value . ($comment === false ? '' : ' ' . substr($assignment, $comment));
        $content = substr_replace($content, $replacement, $offset, strlen($assignment));
    } else {
        $separator = $content === '' || str_ends_with($content, "\n") ? '' : $lineEnding;
        $content .= $separator . "{$name}={$value}" . $lineEnding;
    }
    $generated[] = $name;
}

if ($generated === []) {
    exit(0);
}

if (file_put_contents($envFile, $content, LOCK_EX) !== strlen($content)) {
    fwrite(STDERR, "Could not write the generated keys to .env.\n");
    exit(1);
}

foreach ($generated as $name) {
    echo "Generated {$name} in .env.\n";
}
