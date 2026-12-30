<?php

declare(strict_types=1);

namespace Tests\Performance\Benchmarks;

use MonkeysLegion\Router\CompiledRoutes;
use MonkeysLegion\Router\RouteCollection;
use MonkeysLegion\Router\RouteCompiler;

/**
 * Benchmark route matching performance.
 *
 * Measures the time to match a URL against compiled routes.
 */
final class RoutingBench
{
    private CompiledRoutes $routes10;
    private CompiledRoutes $routes100;
    private CompiledRoutes $routes500;

    public function __construct()
    {
        $this->routes10 = $this->buildRoutes(10);
        $this->routes100 = $this->buildRoutes(100);
        $this->routes500 = $this->buildRoutes(500);
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchMatch10Routes(): void
    {
        $this->routes10->match('GET', '/users/42');
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchMatch100Routes(): void
    {
        $this->routes100->match('GET', '/users/42');
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchMatch500Routes(): void
    {
        $this->routes500->match('GET', '/users/42');
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchMatchStaticRoute(): void
    {
        $this->routes100->match('GET', '/health');
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchMatchPostRoute(): void
    {
        $this->routes100->match('POST', '/api/users');
    }

    private function buildRoutes(int $count): CompiledRoutes
    {
        $collection = new RouteCollection();

        $handler = static fn () => null;
        $collection->add('GET', '/health', $handler, 'health');
        $collection->add('POST', '/api/users', $handler, 'api.users.create');

        // Distinct routes in the same prefix bucket as the target exercise the dynamic matcher.
        for ($i = 0; $i < $count - 3; $i++) {
            $collection->add('GET', "/users/group-{$i}/{id:\d+}", $handler, "users.group.{$i}");
        }
        $collection->add('GET', '/users/{id:\d+}', $handler, 'users.show');

        $compiler = new RouteCompiler();
        return $compiler->compile($collection);
    }
}
