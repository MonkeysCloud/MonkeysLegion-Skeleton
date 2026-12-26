<?php

declare(strict_types=1);

namespace Tests\Worker;

use MonkeysLegion\Framework\Application;
use MonkeysLegion\Framework\Kernel;
use MonkeysLegion\Http\Message\ServerRequest;
use MonkeysLegion\Http\Message\Stream;
use MonkeysLegion\Http\Message\Uri;
use MonkeysLegion\Testing\WorkerTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[RunTestsInSeparateProcesses]
final class WorkerPagesTest extends WorkerTestCase
{
    public static function pages(): iterable
    {
        yield 'home after a missing route' => ['/worker-fixture-missing', '/', 200, 'Welcome'];
        yield 'missing route after home' => ['/', '/worker-fixture-missing', 404, 'Not Found'];
    }

    #[DataProvider('pages')]
    public function testPageMatchesColdBaseline(string $warmup, string $path, int $status, string $title): void
    {
        $basePath = dirname(__DIR__, 2);
        define('ML_BASE_PATH', $basePath);
        // Keep Framework 2.3's legacy-config notices off PHPUnit's child-process stderr.
        ini_set('error_log', $basePath . '/var/log/worker-test.log');
        foreach ([
            'APP_ENV' => 'testing',
            'APP_DEBUG' => 'false',
            'APP_KEY' => bin2hex(random_bytes(32)),
            'JWT_SECRET' => bin2hex(random_bytes(32)),
            'SESSION_DRIVER' => 'file',
            'QUEUE_DEFAULT' => 'null',
        ] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }
        $this->assertRequestIsolation(
            static function () use ($basePath): RequestHandlerInterface {
                $app = Application::createWorker($basePath);
                return (new Kernel($app->boot(), $app))->sequentialHandler();
            },
            static fn () => new ServerRequest('GET', new Uri($warmup), Stream::empty()),
            static fn () => new ServerRequest('GET', new Uri($path), Stream::empty()),
            static function (ResponseInterface $response) use ($title, $status): array {
                $body = (string) $response->getBody();
                self::assertSame($status, $response->getStatusCode());
                self::assertStringContainsString($title, $body);
                self::assertStringStartsWith($status === 200 ? 'text/html' : 'text/plain', $response->getHeaderLine('Content-Type'));
                return [
                    'status' => $response->getStatusCode(),
                    'contentType' => $response->getHeaderLine('Content-Type'),
                    'cacheControl' => $response->getHeaderLine('Cache-Control'),
                    'body' => $body,
                ];
            },
        );
    }
}
