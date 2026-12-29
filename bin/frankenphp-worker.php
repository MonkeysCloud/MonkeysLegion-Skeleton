<?php

declare(strict_types=1);

use App\Service\SequentialWorker;
use App\Service\WorkerSoakProbe;
use MonkeysLegion\Framework\Application;
use MonkeysLegion\Framework\Kernel;
use MonkeysLegion\Http\Factory\HttpFactory;
use MonkeysLegion\Http\Message\ServerRequest;
use MonkeysLegion\Runtime\FrankenPhpWorker;
use MonkeysLegion\Runtime\WorkerLimits;

if (!function_exists('frankenphp_handle_request')
    || (getenv('ML_FRANKENPHP_WORKER') !== '1' && getenv('ML_EXPERIMENTAL_WORKER') !== '1')) {
    throw new LogicException('Run this entry point in FrankenPHP with ML_FRANKENPHP_WORKER=1.');
}

$root = dirname(__DIR__);
define('ML_BASE_PATH', $root);
require $root . '/vendor/autoload.php';

if (!class_exists(FrankenPhpWorker::class) || !method_exists(Application::class, 'createWorker')
    || !method_exists(Kernel::class, 'sequentialHandler')) {
    throw new LogicException('Install compatible Phase 2 framework and runtime packages first.');
}

(new FrankenPhpWorker(
    handler: WorkerSoakProbe::wrap(SequentialWorker::create($root)),
    createRequest: ServerRequest::fromGlobals(...),
    responses: new HttpFactory(),
    limits: new WorkerLimits(maxRequests: 250, maxMemoryBytes: 128 * 1024 * 1024),
))->run();
