<?php

declare(strict_types=1);

namespace Tests\Performance\Benchmarks\Fixtures;

final readonly class DependentService
{
    public function __construct(public SimpleService $dependency)
    {
    }
}
