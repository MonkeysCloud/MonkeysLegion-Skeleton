<?php

declare(strict_types=1);

namespace Tests\Performance\Benchmarks\Fixtures;

use Psr\Log\LoggerInterface;

final readonly class ComplexService
{
    public function __construct(
        public SimpleService $simple,
        public DependentService $dependent,
        public LoggerInterface $logger,
    ) {
    }
}
