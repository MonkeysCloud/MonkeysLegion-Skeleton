<?php

declare(strict_types=1);

namespace Tests\Worker;

use App\Service\SequentialWorker;
use MonkeysLegion\Http\Message\ServerRequest;
use MonkeysLegion\Http\Message\Stream;
use MonkeysLegion\Http\Message\Uri;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

#[RunTestsInSeparateProcesses]
final class WorkerPagesTest extends TestCase
{
    /** @return iterable<string, array{string, int, string, int, string}> */
    public static function pages(): iterable
    {
        $routes = [
            '/' => [200, 'Welcome'],
            '/about' => [200, 'About MonkeysLegion'],
            '/worker-fixture-missing' => [404, 'Not Found'],
        ];
        foreach ($routes as $warmup => [$warmupStatus]) {
            foreach ($routes as $probe => [$status, $title]) {
                yield "$probe after $warmup" => [$warmup, $warmupStatus, $probe, $status, $title];
            }
        }
    }

    #[DataProvider('pages')]
    public function testPageMatchesColdBaseline(
        string $warmup,
        int $warmupStatus,
        string $path,
        int $status,
        string $title,
    ): void {
        $basePath = dirname(__DIR__, 2);
        define('ML_BASE_PATH', $basePath);
        // Keep Framework 2.3's legacy-config notices off PHPUnit's child-process stderr.
        ini_set('error_log', $basePath . '/var/log/worker-test.log');
        $environment = [
            'APP_ENV' => 'testing',
            'APP_DEBUG' => 'false',
            'APP_KEY' => bin2hex(random_bytes(32)),
            'JWT_SECRET' => bin2hex(random_bytes(32)),
            'SESSION_DRIVER' => 'file',
            'QUEUE_DEFAULT' => 'null',
        ];
        foreach ($environment as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }
        $worker = SequentialWorker::create($basePath);
        $baselines = [];
        $nonces = [];
        $clients = ['192.0.2.1', '192.0.2.2'];
        foreach ($clients as $client) {
            // A separate cold handler for each client keeps the baseline genuinely cold.
            $cold = SequentialWorker::create($basePath);
            self::assertNotSame($cold, $worker);
            $baselines[$client] = self::observe($cold->handle(self::request($path, 'en', $client)), $status, $title, $nonces);
        }

        foreach ([$clients, array_reverse($clients)] as $pass => [$first, $second]) {
            $warm = $worker->handle(self::request($warmup, 'fr', $first));
            self::assertSame($warmupStatus, $warm->getStatusCode(), 'The warm-up request must dispatch successfully.');
            $probe = $worker->handle(self::request($path, 'en', $second));
            self::assertSame($baselines[$second], self::observe($probe, $status, $title, $nonces), 'Pass ' . ($pass + 1));
        }
    }

    /**
     * @param array<string, true> $nonces
     * @return array{status:int, contentType:string, cacheControl:string, policy:string, body:string}
     */
    private static function observe(
        ResponseInterface $response,
        int $status,
        string $title,
        array &$nonces,
    ): array {
        $policy = $response->getHeaderLine('Content-Security-Policy-Report-Only');
        $body = (string) $response->getBody();
        self::assertSame($status, $response->getStatusCode());
        self::assertStringContainsString($title, $body);
        if (preg_match("/'nonce-([a-f0-9]{64})'/", $policy, $match) !== 1) {
            self::fail('Expected a fresh CSP nonce in the response policy.');
        }
        $nonce = $match[1];
        self::assertArrayNotHasKey($nonce, $nonces);
        $nonces[$nonce] = true;
        if ($status === 200) {
            self::assertStringContainsString('Documentation', $body);
            self::assertStringContainsString('<style nonce="' . $nonce . '">', $body);
            $body = str_replace('nonce="' . $nonce . '"', 'nonce="{nonce}"', $body);
        }
        $policy = str_replace("'nonce-$nonce'", "'nonce-{nonce}'", $policy);
        self::assertStringStartsWith($status === 200 ? 'text/html' : 'text/plain', $response->getHeaderLine('Content-Type'));

        return [
            'status' => $response->getStatusCode(),
            'contentType' => $response->getHeaderLine('Content-Type'),
            'cacheControl' => $response->getHeaderLine('Cache-Control'),
            'policy' => $policy,
            'body' => $body,
        ];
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
