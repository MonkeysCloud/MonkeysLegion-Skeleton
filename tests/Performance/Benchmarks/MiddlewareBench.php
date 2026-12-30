<?php

declare(strict_types=1);

namespace Tests\Performance\Benchmarks;

use MonkeysLegion\Http\Factory\HttpFactory;
use MonkeysLegion\Http\Message\Response;
use MonkeysLegion\Http\MiddlewareDispatcher;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Benchmark middleware pipeline performance.
 */
final class MiddlewareBench
{
    private MiddlewareDispatcher $dispatcher1;
    private MiddlewareDispatcher $dispatcher5;
    private MiddlewareDispatcher $dispatcher10;
    private ServerRequestInterface $request;

    public function __construct()
    {
        $this->request = (new HttpFactory())->createServerRequest('GET', 'http://localhost:8080/test');
        $this->dispatcher1 = $this->buildDispatcher(1);
        $this->dispatcher5 = $this->buildDispatcher(5);
        $this->dispatcher10 = $this->buildDispatcher(10);
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchPipeline1(): void
    {
        $this->dispatcher1->handle($this->request);
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchPipeline5(): void
    {
        $this->dispatcher5->handle($this->request);
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchPipeline10(): void
    {
        $this->dispatcher10->handle($this->request);
    }

    private function buildDispatcher(int $middlewareCount): MiddlewareDispatcher
    {
        $middleware = new class () implements MiddlewareInterface {
            public function process(
                ServerRequestInterface $request,
                RequestHandlerInterface $handler,
            ): ResponseInterface {
                return $handler->handle($request);
            }
        };

        $finalHandler = new readonly class (Response::text('ok')) implements RequestHandlerInterface {
            public function __construct(private ResponseInterface $response)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->response;
            }
        };

        return new MiddlewareDispatcher(array_fill(0, $middlewareCount, $middleware), $finalHandler);
    }
}
