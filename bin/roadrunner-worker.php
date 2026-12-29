<?php

declare(strict_types=1);

use App\Service\SequentialWorker;
use App\Service\WorkerSoakProbe;
use MonkeysLegion\Runtime\RoadRunnerWorker;
use MonkeysLegion\Runtime\WorkerLimits;
use Nyholm\Psr7\Factory\Psr17Factory;
use Spiral\RoadRunner\Http\PSR7Worker;
use Spiral\RoadRunner\Worker;

if (PHP_SAPI !== 'cli' || (getenv('ML_ROADRUNNER_WORKER') !== '1' && getenv('ML_EXPERIMENTAL_WORKER') !== '1')) {
    throw new LogicException('Run this beta entry point in RoadRunner with ML_ROADRUNNER_WORKER=1.');
}

$root = dirname(__DIR__);
define('ML_BASE_PATH', $root);
require $root . '/vendor/autoload.php';

if (!class_exists(RoadRunnerWorker::class) || !class_exists(PSR7Worker::class) || !class_exists(Psr17Factory::class)) {
    throw new LogicException('Install the optional RoadRunner dependencies listed in docker/roadrunner/README.md.');
}

$factory = new Psr17Factory();
(new RoadRunnerWorker(
    handler: WorkerSoakProbe::wrap(SequentialWorker::create($root)),
    worker: new PSR7Worker(Worker::create(), $factory, $factory, $factory),
    responses: $factory,
    limits: new WorkerLimits(maxRequests: 250, maxMemoryBytes: 128 * 1024 * 1024),
))->run();
