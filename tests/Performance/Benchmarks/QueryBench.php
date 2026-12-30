<?php

declare(strict_types=1);

namespace Tests\Performance\Benchmarks;

use MonkeysLegion\Query\Repository\EntityHydrator;
use Tests\Performance\Benchmarks\Fixtures\BenchUser;

/**
 * Benchmark entity hydration performance.
 *
 * @phpstan-type UserRow array{id: int, name: string, email: string, active: int}
 */
final class QueryBench
{
    private EntityHydrator $hydrator;
    /** @var list<UserRow> */
    private array $rows1;
    /** @var list<UserRow> */
    private array $rows10;
    /** @var list<UserRow> */
    private array $rows100;

    public function __construct()
    {
        $this->hydrator = new EntityHydrator();

        $this->rows1 = $this->makeRows(1);
        $this->rows10 = $this->makeRows(10);
        $this->rows100 = $this->makeRows(100);
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchHydrate1(): void
    {
        $this->hydrateRows($this->rows1);
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchHydrate10(): void
    {
        $this->hydrateRows($this->rows10);
    }

    /**
     * @Revs(50)
     * @Iterations(5)
     * @Warmup(1)
     */
    public function benchHydrate100(): void
    {
        $this->hydrateRows($this->rows100);
    }

    /**
     * @param list<UserRow> $rows
     * @return list<BenchUser>
     */
    private function hydrateRows(array $rows): array
    {
        return array_map(fn (array $row): BenchUser => $this->hydrator->hydrate(BenchUser::class, $row), $rows);
    }

    /** @return list<UserRow> */
    private function makeRows(int $count): array
    {
        $rows = [];
        for ($i = 1; $i <= $count; $i++) {
            $rows[] = [
                'id'    => $i,
                'name'  => "User {$i}",
                'email' => "user{$i}@example.com",
                'active' => 1,
            ];
        }
        return $rows;
    }
}
