<?php

declare(strict_types=1);

namespace Tests\Unit\Controller;

use App\Controller\Api\AuthController;
use App\Dto\LoginRequest;
use App\Dto\CreateUserRequest;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\UserService;
use Psr\EventDispatcher\EventDispatcherInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

#[CoversClass(AuthController::class)]
final class AuthControllerTest extends TestCase
{
    private function makeController(
        ?UserRepository $repo = null,
    ): AuthController {
        $repo ??= $this->createStub(UserRepository::class);
        $service = new UserService(
            $repo,
            $this->createStub(EventDispatcherInterface::class),
            $this->createStub(LoggerInterface::class),
        );

        return new AuthController($repo, $service);
    }

    #[Test]
    public function loginReturns401OnMissingUser(): void
    {
        $repo = $this->createMock(UserRepository::class);
        $repo->method('findByEmail')->willReturn(null);

        $controller = $this->makeController(repo: $repo);
        $response = $controller->login(new LoginRequest('bad@test.com', 'password1'));

        $this->assertSame(401, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(['error' => 'Invalid credentials'], $body);
    }

    #[Test]
    public function loginReturns401OnWrongPassword(): void
    {
        $user = new User();
        $user->email = 'test@test.com';
        $user->name = 'Test';
        $user->password_hash = password_hash('correct1', PASSWORD_DEFAULT);

        $repo = $this->createMock(UserRepository::class);
        $repo->method('findByEmail')->willReturn($user);

        $controller = $this->makeController(repo: $repo);
        $response = $controller->login(new LoginRequest('test@test.com', 'wrong123'));

        $this->assertSame(401, $response->getStatusCode());
    }

    #[Test]
    public function loginReturns200OnValidCredentials(): void
    {
        $user = new User();
        $user->email = 'test@test.com';
        $user->name = 'Test';
        $user->password_hash = password_hash('correct1', PASSWORD_DEFAULT);

        $ref = new \ReflectionProperty($user, 'id');
        $ref->setValue($user, 5);

        $repo = $this->createMock(UserRepository::class);
        $repo->method('findByEmail')->willReturn($user);

        $controller = $this->makeController(repo: $repo);
        $response = $controller->login(new LoginRequest('test@test.com', 'correct1'));

        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(['data' => ['message' => 'Login successful', 'user_id' => 5]], $body);
    }

    #[Test]
    public function registerReturns422WhenEmailExists(): void
    {
        $existing = new User();
        $existing->email = 'taken@test.com';
        $existing->name = 'Existing';

        $repo = $this->createMock(UserRepository::class);
        $repo->method('findByEmail')->willReturn($existing);

        $controller = $this->makeController(repo: $repo);
        $response = $controller->register(new CreateUserRequest(
            'taken@test.com',
            'Name',
            'password1',
        ));

        $this->assertSame(422, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame([
            'error' => 'Validation failed',
            'details' => ['email' => 'Email already registered'],
        ], $body);
    }

    #[Test]
    public function registerReturns201OnSuccess(): void
    {
        $repo = $this->createMock(UserRepository::class);
        $repo->expects(self::once())->method('findByEmail')->with('new@test.com')->willReturn(null);
        $repo->expects(self::once())->method('persist')->willReturnCallback(static function (User $user): void {
            self::assertSame('new@test.com', $user->email);
            self::assertSame('New', $user->name);
            self::assertTrue(password_verify('password1', $user->password_hash));
        });

        $controller = $this->makeController(repo: $repo);
        $response = $controller->register(new CreateUserRequest('new@test.com', 'New', 'password1'));

        $this->assertSame(201, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(['data' => ['message' => 'Registration successful', 'email' => 'new@test.com']], $body);
    }

    #[Test]
    public function logoutReturns200(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);

        $controller = $this->makeController();
        $response = $controller->logout($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(['data' => ['message' => 'Logged out successfully']], $body);
    }
}
