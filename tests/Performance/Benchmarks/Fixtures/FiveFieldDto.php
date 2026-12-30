<?php

declare(strict_types=1);

namespace Tests\Performance\Benchmarks\Fixtures;

use MonkeysLegion\Validation\Attributes\Email;
use MonkeysLegion\Validation\Attributes\NotBlank;
use MonkeysLegion\Validation\Attributes\Range;

class FiveFieldDto
{
    #[NotBlank]
    public string $name = 'John Doe';

    #[Email]
    public string $email = 'john@example.com';

    #[Range(min: 18, max: 120)]
    public int $age = 30;

    #[NotBlank]
    public string $city = 'NYC';

    #[NotBlank]
    public string $phone = '555-1234';
}
