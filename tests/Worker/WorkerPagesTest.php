<?php

declare(strict_types=1);

namespace Tests\Worker;

use App\Service\SequentialWorker;
use MonkeysLegion\Http\Message\ServerRequest;
use MonkeysLegion\Http\Message\Stream;
use MonkeysLegion\Http\Message\Uri;
use MonkeysLegion\Testing\WorkerTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[RunTestsInSeparateProcesses]
final class WorkerPagesTest extends WorkerTestCase
{
    public static function pages(): iterable
    {
        $routes = [
            '/' => [200, 'Welcome'],
            '/about' => [200, 'About MonkeysLegion'],
            '/worker-fixture-missing' => [404, 'Not Found'],
        ];
        foreach (array_keys($routes) as $warmup) {
            foreach ($routes as $probe => [$status, $title]) {
                yield "$probe after $warmup" => [$warmup, $probe, $status, $title];
            }
        }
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
            static fn (): RequestHandlerInterface => SequentialWorker::create($basePath),
            static fn (): ServerRequestInterface => self::request($warmup, 'fr', '192.0.2.1'),
            static fn (): ServerRequestInterface => self::request($path, 'en', '192.0.2.2'),
            static function (ResponseInterface $response) use ($title, $status): array {
                $body = (string) $response->getBody();
                self::assertSame($status, $response->getStatusCode());
                self::assertStringContainsString($title, $body);
                if ($status === 200) {
                    self::assertStringContainsString('Documentation', $body);
                }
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

    private static function request(string $path, string $locale, string $client): ServerRequestInterface
    {
        return new ServerRequest(
            'GET',
            new Uri($path),
            Stream::empty(),
            headers: ['Accept-Language' => $locale],
            serverParams: ['REMOTE_ADDR' => $client],
        );
    }
}
