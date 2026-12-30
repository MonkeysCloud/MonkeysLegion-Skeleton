<?php

declare(strict_types=1);

namespace Tests\Performance\Benchmarks;

use MonkeysLegion\DI\Container;
use MonkeysLegion\DI\ContainerBuilder;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Tests\Performance\Benchmarks\Fixtures\ComplexService;
use Tests\Performance\Benchmarks\Fixtures\DependentService;
use Tests\Performance\Benchmarks\Fixtures\SimpleService;

/**
 * Benchmark DI container service resolution.
 */
final class ContainerBench
{
    private Container $container;

    public function __construct()
    {
        $builder = new ContainerBuilder();
        $builder->bind(LoggerInterface::class, NullLogger::class);

        // Resolve the full service graph on each call, not just the cached instance.
        $builder->transient(SimpleService::class);
        $builder->transient(DependentService::class);
        $builder->transient(ComplexService::class);

        $this->container = $builder->build();
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchResolveSimple(): void
    {
        $this->container->get(SimpleService::class);
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchResolveDependent(): void
    {
        $this->container->get(DependentService::class);
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchResolveComplex(): void
    {
        $this->container->get(ComplexService::class);
    }

    /**
     * @Revs(50)
     * @Iterations(5)
     * @Warmup(1)
     */
    public function benchHasCheck(): void
    {
        $this->container->has(ComplexService::class);
    }
}
