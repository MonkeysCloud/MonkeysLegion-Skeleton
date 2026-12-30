<?php

declare(strict_types=1);

namespace Tests\Performance\Benchmarks\Fixtures;

use MonkeysLegion\Validation\Attributes\Min;
use MonkeysLegion\Validation\Attributes\NotBlank;
use MonkeysLegion\Validation\Attributes\Type;

final class TwentyFieldDto extends TenFieldDto
{
    #[NotBlank]
    public string $bio = 'Software developer';

    #[NotBlank]
    public string $twitter = '@johndoe';

    #[NotBlank]
    public string $github = 'johndoe';

    #[NotBlank]
    public string $linkedin = 'johndoe';

    #[Min(0)]
    public int $salary = 75000;

    #[Min(0)]
    public int $bonus = 5000;

    #[NotBlank]
    public string $startDate = '2024-01-15';

    #[NotBlank]
    public string $department = 'Engineering';

    #[NotBlank]
    public string $level = 'Senior';

    #[Type('bool')]
    public bool $remote = true;
}
