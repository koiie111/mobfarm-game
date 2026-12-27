<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ProfileContextTest extends TestCase
{
    public function testMissingContextAndCollectiveAreHandledBeforeUse(): void
    {
        $process = proc_open([PHP_BINARY, __DIR__ . '/../Support/profile_context_probe.php'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        self::assertIsResource($process);
        $out = stream_get_contents($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0, proc_close($process), $err);
        $result = json_decode($out, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([[null, null], 1], $result[0]);
        self::assertSame([[['id_collective' => 7], null], 2], $result[1]);
        self::assertSame([[['id_collective' => 7], ['id' => 7]], 2], $result[2]);
        foreach ([$result[3], $result[4]] as [$status, $body]) {
            self::assertSame(404, $status);
            self::assertStringContainsString('Профиль недоступен', $body);
        }
    }
}
