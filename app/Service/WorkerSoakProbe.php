<?php

declare(strict_types=1);

namespace App\Service;

use LogicException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** Test-only response instrumentation shared by the sequential adapters. */
final class WorkerSoakProbe implements RequestHandlerInterface
{
    private int $requests = 0;

    private function __construct(
        private readonly RequestHandlerInterface $inner,
        private readonly string $marker,
        private readonly string $boot,
    ) {
    }

    public static function wrap(RequestHandlerInterface $handler): RequestHandlerInterface
    {
        $marker = getenv('ML_WORKER_SOAK_MARKER');
        if ($marker === false) {
            return $handler;
        }
        if (preg_match('/\A[0-9a-f]{32}\z/', $marker) !== 1) {
            throw new LogicException('Invalid worker soak marker.');
        }

        return new self($handler, $marker, bin2hex(random_bytes(16)));
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        ++$this->requests;

        return $this->inner->handle($request)
            ->withHeader('X-ML-Worker-Soak', $this->marker)
            ->withHeader('X-ML-Worker-Boot', $this->boot)
            ->withHeader('X-ML-Worker-Request', (string) $this->requests);
    }
}
