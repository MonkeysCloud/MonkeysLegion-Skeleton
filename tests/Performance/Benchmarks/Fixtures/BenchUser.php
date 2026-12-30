<?php

declare(strict_types=1);

namespace Tests\Performance\Benchmarks\Fixtures;

use MonkeysLegion\Entity\Attributes\Entity;
use MonkeysLegion\Entity\Attributes\Field;
use MonkeysLegion\Entity\Attributes\Id;

#[Entity(table: 'bench_users')]
final class BenchUser
{
    #[Id]
    #[Field(type: 'int')]
    public int $id;

    #[Field(type: 'string')]
    public string $name;

    #[Field(type: 'string')]
    public string $email;

    #[Field(type: 'boolean')]
    public bool $active;
}
