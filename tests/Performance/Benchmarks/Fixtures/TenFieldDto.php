<?php

declare(strict_types=1);

namespace Tests\Performance\Benchmarks\Fixtures;

use MonkeysLegion\Validation\Attributes\NotBlank;
use MonkeysLegion\Validation\Attributes\Url;

class TenFieldDto extends FiveFieldDto
{
    #[NotBlank]
    public string $address = '123 Main St';

    #[NotBlank]
    public string $zip = '10001';

    #[NotBlank]
    public string $country = 'USA';

    #[NotBlank]
    public string $company = 'Acme Inc';

    #[Url]
    public string $website = 'https://example.com';
}
