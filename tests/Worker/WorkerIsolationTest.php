<?php

declare(strict_types=1);

namespace Tests\Worker;

use MonkeysLegion\Auth\Contract\AuthenticatableInterface;
use MonkeysLegion\Auth\Contract\UserProviderInterface;
use MonkeysLegion\Auth\Guard\AuthManager;
use MonkeysLegion\Auth\Guard\SessionGuard;
use MonkeysLegion\Contracts\ResetInterface;
use MonkeysLegion\DI\Container;
use MonkeysLegion\Framework\Application;
use MonkeysLegion\Framework\Kernel;
use MonkeysLegion\Http\Message\Response;
use MonkeysLegion\Http\Message\ServerRequest;
use MonkeysLegion\Http\Message\Stream;
use MonkeysLegion\Http\Message\Uri;
use MonkeysLegion\Http\MiddlewareDispatcher;
use MonkeysLegion\I18n\LocaleManager;
use MonkeysLegion\Session\Contracts\SessionDriverInterface;
use MonkeysLegion\Session\SessionManager;
use MonkeysLegion\Testing\WorkerTestCase;
use MonkeysLegion\Tenancy\Context\TenantContext;
use MonkeysLegion\Tenancy\Entity\Tenant;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

final class WorkerIsolationTest extends WorkerTestCase
{
    /** @return iterable<string, array{bool, bool}> */
    public static function cases(): iterable
    {
        yield 'successful warm-up, authenticated probe' => [false, true];
        yield 'successful warm-up, anonymous probe' => [false, false];
        yield 'failed warm-up, authenticated probe' => [true, true];
        yield 'failed warm-up, anonymous probe' => [true, false];
    }

    #[DataProvider('cases')]
    public function testWorkerMatchesColdBaseline(bool $fails, bool $authenticated): void
    {
        self::assertNull(TenantContext::get());
        $probe = $authenticated ? '/beta' : '/anonymous';
        try {
            $this->assertRequestIsolation(
                fn () => $this->bootWorker(),
                static fn () => self::request($fails ? '/fail' : '/alpha'),
                static fn () => self::request($probe),
                static function (ResponseInterface $response) use ($authenticated): array {
                    $body = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
                    self::assertSame(200, $response->getStatusCode());
                    self::assertIsArray($body);
                    self::assertArrayHasKey('before', $body);
                    self::assertArrayHasKey('after', $body);
                    self::assertSame([null, false, null, 'en', 'boot'], $body['before']);
                    self::assertSame($authenticated ? [2, 'beta', 'es'] : [null, null, 'en'], $body['after']);
                    self::assertNull(TenantContext::get());
                    $headers = array_change_key_case($response->getHeaders(), CASE_LOWER);
                    ksort($headers);
                    return ['status' => $response->getStatusCode(), 'headers' => $headers, 'body' => $body];
                },
            );
        } finally {
            TenantContext::reset();
        }
    }

    private static function request(string $path): ServerRequestInterface
    {
        return new ServerRequest('GET', new Uri($path), Stream::empty());
    }

    private function bootWorker(): RequestHandlerInterface
    {
        $driver = $this->createStub(SessionDriverInterface::class);
        $driver->method('lock')->willReturn(true);
        $driver->method('unlock')->willReturn(true);
        $session = new SessionManager($driver);
        $guard = new SessionGuard($session, $this->createStub(UserProviderInterface::class));
        $users = [];
        foreach ([1, 2] as $id) {
            $users[$id] = $this->createStub(AuthenticatableInterface::class);
            $users[$id]->method('getAuthIdentifier')->willReturn($id);
        }
        $locales = new LocaleManager('en', ['en', 'fr', 'es']);
        $state = new WorkerFixtureState();
        $failure = new RuntimeException('Synthetic failing request');
        $endpoint = new class ($session, $guard, $locales, $state, $users, $failure) implements RequestHandlerInterface {
            /** @param array<int, AuthenticatableInterface> $users */
            public function __construct(
                private readonly SessionManager $session,
                private readonly SessionGuard $guard,
                private readonly LocaleManager $locales,
                private readonly WorkerFixtureState $state,
                private readonly array $users,
                private readonly RuntimeException $failure,
            ) {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $before = [$this->guard->id(), $this->session->isStarted, TenantContext::key(),
                    $this->locales->getLocale(), $this->state->config];
                $this->session->start();
                WorkerIsolationTest::assertNull($this->session->get('fixture-user'));
                $path = $request->getUri()->getPath();
                $id = match ($path) {
                    '/alpha', '/fail' => 1,
                    '/beta' => 2,
                    default => null,
                };
                if ($id !== null) {
                    $this->guard->login($this->users[$id]);
                    $this->session->set('fixture-user', $id);
                    TenantContext::set(Tenant::fromRow(['id' => $id, 'key' => $id === 1 ? 'alpha' : 'beta']));
                    $this->locales->setLocale($id === 1 ? 'fr' : 'es');
                    $this->state->config = 'request-' . $id;
                }
                WorkerIsolationTest::assertSame($id, $this->guard->id());
                WorkerIsolationTest::assertSame($id, $this->session->get('fixture-user'));
                if ($path === '/fail') {
                    throw $this->failure;
                }

                return Response::json([
                    'before' => $before,
                    'after' => [$this->guard->id(), TenantContext::key(), $this->locales->getLocale()],
                ])->withHeader('Content-Language', $this->locales->getLocale());
            }
        };
        $reset = new readonly class ($locales, $state) implements ResetInterface {
            public function __construct(private LocaleManager $locales, private WorkerFixtureState $state)
            {
            }

            public function reset(): void
            {
                TenantContext::reset();
                $this->locales->reset();
                $this->state->config = 'boot';
            }
        };
        $kernel = new Kernel(new Container([
            SessionManager::class => $session,
            AuthManager::class => (new AuthManager())->register('session', $guard),
            MiddlewareDispatcher::class => new MiddlewareDispatcher([], $endpoint),
        ]), Application::createWorker(dirname(__DIR__, 2)));
        $worker = $kernel->sequentialHandler([$reset]);

        return new readonly class ($worker, $failure) implements RequestHandlerInterface {
            public function __construct(private RequestHandlerInterface $worker, private RuntimeException $failure)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                // Let the real cleanup run after the exception, then translate only the intended failure.
                try {
                    return $this->worker->handle($request);
                } catch (RuntimeException $error) {
                    if ($error !== $this->failure) {
                        throw $error;
                    }
                    return Response::json(['message' => 'Synthetic failure'], 500);
                }
            }
        };
    }
}
