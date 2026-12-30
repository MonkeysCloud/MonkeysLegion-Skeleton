<?php

declare(strict_types=1);

namespace Tests\Integration\Repository;

use App\Repository\UserRepository;
use Tests\Integration\IntegrationTestCase;

class UserRepositoryTest extends IntegrationTestCase
{
    public function testRepositoryCanBeResolved(): void
    {
        $repo = $this->container->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $repo);
    }
}
