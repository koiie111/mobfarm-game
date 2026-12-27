<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class CollectiveStartProbeTest extends TestCase
{
    public function testDisappearedMembershipAndIncomeWithoutCollective(): void
    {
        foreach (['start', 'money', 'taxed'] as $mode) {
        $process = proc_open([PHP_BINARY, __DIR__.'/../Support/collective_start_probe.php', $mode], [1=>['pipe','w'], 2=>['pipe','w']], $pipes, __DIR__.'/../..');
        self::assertIsResource($process);
        $output=stream_get_contents($pipes[1]);
        $error=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0, proc_close($process), $error);
        self::assertSame("OK\n", $output);
        }
    }
}
