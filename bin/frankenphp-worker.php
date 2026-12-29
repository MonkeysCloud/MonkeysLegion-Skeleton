<?php

declare(strict_types=1);

use App\Service\SequentialWorker;
use MonkeysLegion\Framework\Application;
use MonkeysLegion\Framework\Kernel;
use MonkeysLegion\Http\Factory\HttpFactory;
use MonkeysLegion\Http\Message\ServerRequest;
use MonkeysLegion\Runtime\FrankenPhpWorker;
use MonkeysLegion\Runtime\WorkerLimits;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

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

$handler = SequentialWorker::create($root);
$soakMarker = getenv('ML_WORKER_SOAK_MARKER');
if ($soakMarker !== false) {
    if (preg_match('/\A[0-9a-f]{32}\z/', $soakMarker) !== 1) {
        throw new LogicException('Invalid worker soak marker.');
    }
    $handler = new class ($handler, $soakMarker, bin2hex(random_bytes(16))) implements RequestHandlerInterface {
        private int $requests = 0;

        public function __construct(
            private readonly RequestHandlerInterface $inner,
            private readonly string $marker,
            private readonly string $boot,
        ) {}

        public function handle(ServerRequestInterface $request): ResponseInterface
        {
            ++$this->requests;

            return $this->inner->handle($request)
                ->withHeader('X-ML-Worker-Soak', $this->marker)
                ->withHeader('X-ML-Worker-Boot', $this->boot)
                ->withHeader('X-ML-Worker-Request', (string) $this->requests);
        }
    };
}

(new FrankenPhpWorker(
    handler: $handler,
    createRequest: ServerRequest::fromGlobals(...),
    responses: new HttpFactory(),
    limits: new WorkerLimits(maxRequests: 250, maxMemoryBytes: 128 * 1024 * 1024),
))->run();
