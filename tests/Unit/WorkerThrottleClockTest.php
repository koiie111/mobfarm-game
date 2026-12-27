<?php
use PHPUnit\Framework\TestCase;

final class WorkerThrottleClockTest extends TestCase
{
    public function testClockIsReadAfterPlayerLock(): void
    {
        $pipes = [];
        $process = proc_open([PHP_BINARY, __DIR__ . '/../Support/worker_throttle_clock_probe.php'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        self::assertIsResource($process);
        $out = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        self::assertSame(0, proc_close($process), $error);
        self::assertSame(['lock', 'clock', 101000001], json_decode($out, true, 512, JSON_THROW_ON_ERROR));
    }
}
