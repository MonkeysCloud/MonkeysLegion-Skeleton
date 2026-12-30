<?php

declare(strict_types=1);

namespace Tests\Unit\Controller;

use App\Controller\HomeController;
use App\Controller\PageController;
use Laminas\Diactoros\ServerRequest;
use MonkeysLegion\Http\Middleware\CspMiddleware;
use MonkeysLegion\Template\Compiler;
use MonkeysLegion\Template\Loader;
use MonkeysLegion\Template\Parser;
use MonkeysLegion\Template\Renderer;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class WelcomeCspTest extends TestCase
{
    public function testHomeAndAboutMatchTheResponseNonceAndAreNotCacheable(): void
    {
        $cache = sys_get_temp_dir() . '/ml-welcome-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($cache, 0700));
        try {
            $parser = new Parser();
            $loader = new Loader(dirname(__DIR__, 3) . '/resources/views', $cache);
            $home = new HomeController(new Renderer($parser, new Compiler($parser), $loader, false, $cache));
            $csp = new CspMiddleware(directives: ['style-src' => "'self' 'nonce-{nonce}'"]);
            $nonces = [];
            foreach ([$home->index(...), (new PageController($home))->about(...)] as $action) {
                $handler = new class ($action) implements RequestHandlerInterface {
                    /** @param \Closure(ServerRequestInterface): ResponseInterface $action */
                    public function __construct(private readonly \Closure $action)
                    {
                    }

                    public function handle(ServerRequestInterface $request): ResponseInterface
                    {
                        return ($this->action)($request);
                    }
                };
                $response = $csp->process(new ServerRequest(), $handler);
                self::assertSame(200, $response->getStatusCode());
                $policy = $response->getHeaderLine('Content-Security-Policy');
                if (preg_match("/'nonce-([a-f0-9]{64})'/", $policy, $match) !== 1) {
                    self::fail('Expected a CSP nonce in: ' . $policy);
                }
                $nonce = $match[1];
                self::assertStringContainsString('<style nonce="' . $nonce . '">', (string) $response->getBody());
                self::assertSame('private, no-store', $response->getHeaderLine('Cache-Control'));
                $nonces[] = $nonce;
            }
            self::assertNotSame(...$nonces);
        } finally {
            foreach (glob($cache . '/*') ?: [] as $file) {
                unlink($file);
            }
            rmdir($cache);
        }
    }
}
