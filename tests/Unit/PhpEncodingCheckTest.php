<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class PhpEncodingCheckTest extends TestCase
{
    public function testRejectsBomAndCrLfWithoutReadingExcludedPaths(): void
    {
        $directory = sys_get_temp_dir() . '/php-encoding-' . bin2hex(random_bytes(8));
        mkdir($directory);
        try {
            file_put_contents($directory . '/ok.php', "<?php\n");
            file_put_contents($directory . '/bom.php', "\xef\xbb\xbf<?php\n");
            file_put_contents($directory . '/crlf.php', "<?php\r\n");
            $command = [PHP_BINARY, __DIR__ . '/../../docker/check-php-encoding.php'];
            $process = proc_open($command, [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, $directory);
            self::assertIsResource($process);
            fwrite($pipes[0], "ok.php\0bom.php\0crlf.php\0inc/config.local.php\0_cron/cron_key.php\0attic/missing.php\0");
            fclose($pipes[0]);
            $output = stream_get_contents($pipes[1]);
            $errors = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            self::assertSame(1, proc_close($process));
            self::assertStringContainsString('bom.php: BOM', $errors);
            self::assertStringContainsString('crlf.php: CRLF', $errors);
            self::assertStringNotContainsString('config.local', $errors);
            self::assertSame('', $output);
        } finally {
            foreach (['ok.php', 'bom.php', 'crlf.php'] as $file) {
                if (is_file($directory . '/' . $file)) unlink($directory . '/' . $file);
            }
            rmdir($directory);
        }
    }
}
