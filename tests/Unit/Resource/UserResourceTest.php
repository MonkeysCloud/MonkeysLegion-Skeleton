<?php

declare(strict_types=1);

namespace Tests\Unit\Resource;

use App\Entity\User;
use App\Resource\UserResource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(UserResource::class)]
final class UserResourceTest extends TestCase
{
    private function makeUser(): User
    {
        $user = new User();
        $user->email = 'test@example.com';
        $user->name = 'Jorge';
        $user->password_hash = 'hash';
        $user->markEmailVerified();

        $ref = new \ReflectionProperty($user, 'id');
        $ref->setValue($user, 1);
        $ref = new \ReflectionProperty($user, 'created_at');
        $ref->setValue($user, new \DateTimeImmutable('2026-01-01T00:00:00+00:00'));
        $ref = new \ReflectionProperty($user, 'updated_at');
        $ref->setValue($user, new \DateTimeImmutable('2026-01-02T00:00:00+00:00'));

        return $user;
    }

    #[Test]
    public function toArrayReturnsCorrectStructure(): void
    {
        $user = $this->makeUser();
        $data = UserResource::toArray($user);

        self::assertSame([
            'id' => 1,
            'type' => 'users',
            'attributes' => [
                'email' => 'test@example.com',
                'name' => 'Jorge',
                'is_verified' => true,
                'created_at' => '2026-01-01T00:00:00+00:00',
                'updated_at' => '2026-01-02T00:00:00+00:00',
            ],
        ], $data);
    }

    #[Test]
    public function makeReturnsJsonResponse(): void
    {
        $user = $this->makeUser();
        $response = UserResource::make($user);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('application/json', $response->getHeaderLine('Content-Type'));

        $body = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(['data' => UserResource::toArray($user)], $body);
    }

    #[Test]
    public function makeAcceptsCustomStatus(): void
    {
        $user = $this->makeUser();
        $response = UserResource::make($user, 201);

        $this->assertSame(201, $response->getStatusCode());
    }

    #[Test]
    public function collectionReturnsArrayWithMeta(): void
    {
        $first = $this->makeUser();
        $second = $this->makeUser();
        $second->email = 'other@example.com';
        $response = UserResource::collection([$first, $second]);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame([
            'data' => [UserResource::toArray($first), UserResource::toArray($second)],
            'meta' => ['total' => 2],
        ], $body);
    }

    #[Test]
    public function collectionHandlesEmptyArray(): void
    {
        $response = UserResource::collection([]);

        $body = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(['data' => [], 'meta' => ['total' => 0]], $body);
    }
}
