<?php

declare(strict_types=1);

namespace Tests\Performance\Benchmarks;

use MonkeysLegion\Template\Compiler;
use MonkeysLegion\Template\Loader;
use MonkeysLegion\Template\Parser;
use MonkeysLegion\Template\Renderer;
use RuntimeException;

/**
 * Benchmark template rendering performance.
 */
final class TemplateBench
{
    private Renderer $renderer;
    private string $cacheDir;
    /** @var array<string, string|list<string>> */
    private array $vars10;
    /** @var array<string, string|list<string>> */
    private array $vars100;
    /** @var list<array{id: int, name: string}> */
    private array $items;

    public function __construct()
    {
        $cacheDir = sys_get_temp_dir() . '/ml-bench-templates-' . bin2hex(random_bytes(8));
        if (!mkdir($cacheDir, 0700)) {
            throw new RuntimeException("Unable to create benchmark template cache: {$cacheDir}");
        }
        $this->cacheDir = $cacheDir;
        $parser = new Parser();
        $this->renderer = new Renderer(
            parser: $parser,
            compiler: new Compiler($parser),
            loader: new Loader(__DIR__ . '/templates', $cacheDir, templateExtension: '.ml'),
            cacheDir: $cacheDir,
        );

        $this->vars10 = $this->makeVariables(10);
        $this->vars100 = $this->makeVariables(100);
        $this->items = array_map(static fn (int $i) => ['id' => $i, 'name' => "Item {$i}"], range(1, 1000));

        // Compile both source templates outside the measured subjects.
        $this->renderer->render('simple', $this->vars10);
        $this->renderer->render('loop', ['items' => $this->items]);
    }

    public function __destruct()
    {
        $this->renderer->getViewCache()->flush();
        rmdir($this->cacheDir);
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchRender10Vars(): void
    {
        $this->renderer->render('simple', $this->vars10);
    }

    /**
     * @Revs(50)
     * @Iterations(5)
     * @Warmup(1)
     */
    public function benchRender100Vars(): void
    {
        $this->renderer->render('simple', $this->vars100);
    }

    /**
     * @Revs(20)
     * @Iterations(5)
     * @Warmup(1)
     */
    public function benchRenderLoop1000(): void
    {
        $this->renderer->render('loop', ['items' => $this->items]);
    }

    /** @return array<string, string|list<string>> */
    private function makeVariables(int $count): array
    {
        $data = [];
        for ($i = 0; $i < $count; $i++) {
            $data["var{$i}"] = "value{$i}";
        }
        return $data + ['names' => array_keys($data)];
    }
}
