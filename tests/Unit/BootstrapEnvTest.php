<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BootstrapEnvTest extends TestCase
{
    #[DataProvider('environments')]
    public function testBootstrapsMissingKeysWithoutOverwritingExistingValues(
        ?string $existingEnv,
        string $expectedEnvPattern,
    ): void {
        $root = sys_get_temp_dir() . '/ml-bootstrap-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($root . '/bin', 0700, true));
        $script = $root . '/bin/bootstrap-env.php';
        $env = $root . '/.env';
        $example = $env . '.example';
        $template = "# APP_KEY=example\nJWT_SECRET=\nAPP_NAME=Starter\n";

        try {
            self::assertTrue(copy(dirname(__DIR__, 2) . '/bin/bootstrap-env.php', $script));
            self::assertNotFalse(file_put_contents($example, $template));
            if ($existingEnv !== null) {
                self::assertNotFalse(file_put_contents($env, $existingEnv));
            }

            $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script) . ' 2>&1';
            exec($command, $output, $code);
            self::assertSame(0, $code, implode("\n", $output));
            $content = file_get_contents($env);
            self::assertIsString($content);
            self::assertMatchesRegularExpression($expectedEnvPattern, $content);
            if ($existingEnv === null) {
                if (preg_match('/^APP_KEY=base64:(.+)$/m', $content, $appKey) !== 1) {
                    self::fail('The generated APP_KEY was not found.');
                }
                if (preg_match('/^JWT_SECRET=([a-f0-9]{64})$/m', $content, $jwtSecret) !== 1) {
                    self::fail('The generated JWT_SECRET was not found.');
                }

                $appKeyBytes = base64_decode($appKey[1], true);
                $jwtSecretBytes = hex2bin($jwtSecret[1]);
                self::assertIsString($appKeyBytes);
                self::assertIsString($jwtSecretBytes);
                self::assertSame(32, strlen($appKeyBytes));
                self::assertSame(32, strlen($jwtSecretBytes));
                self::assertNotSame($appKeyBytes, $jwtSecretBytes);
            }

            $output = [];
            exec($command, $output, $code);
            self::assertSame(0, $code, implode("\n", $output));
            self::assertSame([], $output);
            self::assertSame($content, file_get_contents($env));
            self::assertSame($template, file_get_contents($example));
        } finally {
            foreach ([$env, $example, $script] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($root . '/bin');
            rmdir($root);
        }
    }

    public function testDockerBootstrapPreservesCustomSettingsAndIsIdempotent(): void
    {
        $root = sys_get_temp_dir() . '/ml-docker-bootstrap-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($root . '/bin', 0700, true));
        $script = $root . '/bin/bootstrap-env.php';
        $env = $root . '/.env';
        $example = $env . '.example';
        $docker = $env . '.docker';

        try {
            self::assertTrue(copy(dirname(__DIR__, 2) . '/bin/bootstrap-env.php', $script));
            $template = "DB_HOST=127.0.0.1\nDB_PORT=3306\nSESSION_DRIVER=file\nJWT_SECRET=\n";
            self::assertNotFalse(file_put_contents($example, $template));
            $dockerTemplate = "DB_HOST=postgres\nDB_PORT=5432\nSESSION_DRIVER=redis\n"
                . "REDIS_HOST=redis\nREDIS_PASSWORD=\nMEILI_MASTER_KEY=\n";
            $existingEnv = str_replace('3306', '5555', $template)
                . "APP_KEY=keep-me\nREDIS_PASSWORD= # generate\nMEILI_MASTER_KEY=keep-meili\n";
            self::assertNotFalse(file_put_contents($docker, $dockerTemplate));
            self::assertNotFalse(file_put_contents($env, $existingEnv));

            $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script) . ' --docker 2>&1';
            exec($command, $output, $code);
            self::assertSame(0, $code, implode("\n", $output));
            $content = file_get_contents($env);
            self::assertIsString($content);
            self::assertStringContainsString("DB_HOST=postgres\nDB_PORT=5555\nSESSION_DRIVER=redis\n", $content);
            self::assertStringContainsString("REDIS_HOST=redis\n", $content);
            self::assertStringContainsString("APP_KEY=keep-me\n", $content);
            self::assertStringContainsString("MEILI_MASTER_KEY=keep-meili\n", $content);
            self::assertMatchesRegularExpression('/^REDIS_PASSWORD=[ \t]*[a-f0-9]{64} # generate$/m', $content);

            exec($command, $output, $code);
            self::assertSame(0, $code);
            self::assertSame($content, file_get_contents($env));
            self::assertSame($template, file_get_contents($example));
        } finally {
            foreach ([$env, $example, $docker, $script] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($root . '/bin');
            rmdir($root);
        }
    }

    /** @return iterable<string, array{?string, string}> */
    public static function environments(): iterable
    {
        $appKey = 'base64:[A-Za-z0-9+/]{43}=';
        $jwtSecret = '[a-f0-9]{64}';
        yield 'fresh install' => [
            null,
            "~\\A# APP_KEY=example\\nJWT_SECRET=$jwtSecret\\nAPP_NAME=Starter\\nAPP_KEY=$appKey\\n\\z~",
        ];
        yield 'keep an existing app key and fill a blank JWT secret' => [
            "APP_KEY=existing\r\nJWT_SECRET=\"\" # local signing\r\nAPP_NAME=Custom\r\n",
            "~\\AAPP_KEY=existing\\r\\nJWT_SECRET=$jwtSecret # local signing\\r\\nAPP_NAME=Custom\\r\\n\\z~",
        ];
        yield 'append a JWT secret to an existing file without a final newline' => [
            'APP_KEY=existing',
            "~\\AAPP_KEY=existing\\nJWT_SECRET=$jwtSecret\\n\\z~",
        ];
        yield 'keep an existing JWT secret and fill the app key' => [
            "APP_KEY=\nexport JWT_SECRET='custom#secret' # keep\n",
            "~\\AAPP_KEY=$appKey\\nexport JWT_SECRET='custom#secret' # keep\\n\\z~",
        ];
    }
}
