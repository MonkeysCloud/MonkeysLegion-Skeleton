<?php

declare(strict_types=1);

namespace Tests\Support;

use MonkeysLegion\Framework\Application;

final class HttpTestApplication
{
    /** Use in an isolated PHPUnit process: application boot changes global state. */
    public static function create(): Application
    {
        $basePath = dirname(__DIR__, 2);
        if (!defined('ML_BASE_PATH')) {
            define('ML_BASE_PATH', $basePath);
        }

        $environment = [
            'APP_ENV' => 'testing',
            'APP_DEBUG' => 'false',
            'SESSION_DRIVER' => 'file',
            'QUEUE_DEFAULT' => 'null',
            'JWT_SECRET' => bin2hex(random_bytes(32)),
        ];
        foreach ($environment as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }

        return Application::createWorker(basePath: $basePath);
    }
}
