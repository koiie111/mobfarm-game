<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IconAtomicProbeTest extends TestCase
{
    public static function cases(): array
    {
        return [
            ['buy_failure', 5000, 2], ['clean_failure', 5000, 2],
            ['buy_repeat', 4000, 1], ['clean_repeat', 4999, 0],
        ];
    }

    #[DataProvider('cases')]
    public function testRollbackAndRepeat(string $mode, int $rubies, int|string $icon): void
    {
        $process=proc_open([PHP_BINARY, __DIR__.'/../Support/iconka/probe.php', $mode], [1=>['pipe','w'],2=>['pipe','w']], $pipes, __DIR__.'/../..');
        self::assertIsResource($process);
        $output=stream_get_contents($pipes[1]); $error=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0, proc_close($process), $error);
        $state=json_decode($output, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($rubies, $state['rubies']);
        self::assertSame($icon, $state['iconka']);
    }
}
