<?php

declare(strict_types=1);

namespace Tests\Unit\Controller;

use App\Controller\HomeController;
use MonkeysLegion\Template\Renderer;
use MonkeysLegion\Template\Compiler;
use MonkeysLegion\Template\Loader;
use MonkeysLegion\Template\Parser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(HomeController::class)]
final class HomeControllerTest extends TestCase
{
    #[Test]
    public function indexReturns200WithHtml(): void
    {
        // Renderer is final — create a real instance with a mock Loader
        $tempDir = sys_get_temp_dir() . '/ml_test_' . uniqid();
        self::assertTrue(mkdir($tempDir, 0700));
        $templatePath = $tempDir . '/home.ml.php';
        $compiledPath = $tempDir . '/home.compiled.php';

        try {
            $template = '<html><body>Home Page</body></html>';
            self::assertSame(strlen($template), file_put_contents($templatePath, $template));

            $loader = $this->createMock(Loader::class);
            $loader->method('getSourcePath')->with('home')->willReturn($templatePath);
            $loader->method('getCompiledPath')->willReturn($compiledPath);

            $parser = new Parser();
            $compiler = new Compiler($parser);
            $renderer = new Renderer($parser, $compiler, $loader, false, $tempDir);

            $controller = new HomeController($renderer);
            $response = $controller->index(new \Laminas\Diactoros\ServerRequest());

            self::assertSame(200, $response->getStatusCode());
            self::assertStringStartsWith('text/html', $response->getHeaderLine('Content-Type'));
            self::assertStringContainsString('Home Page', (string) $response->getBody());
        } finally {
            foreach ([$templatePath, $compiledPath] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($tempDir);
        }
    }
}
