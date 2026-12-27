<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../../inc/lib/collective_recalculate.php';

final class CollectiveRecalculateUnitTest extends TestCase
{
    public function testOptionalMaintenanceWithoutCollectiveKeepsPageStatus(): void
    {
        http_response_code(200);
        try {
            include __DIR__.'/../../inc/count_cash.php';
            self::assertSame(200, http_response_code());
        } finally { http_response_code(200); }
    }

    public function testClampingKeepsLegacyBoundaryWithoutFloatingPoint(): void
    {
        foreach (['0' => '0', '0.99' => '0', '000.999999' => '0', '1' => '1',
            '1.000001' => '1.000001', str_repeat('9',65) => str_repeat('9',65)] as $input => $expected) {
            self::assertSame($expected, collective_clamp_total((string)$input));
        }
    }

    public function testArchiveLockNameMatchesArchiveProtocol(): void
    {
        self::assertSame(substr('db06:' . hash('sha256', 'kolhoz_test'), 0, 64), collective_history_lock_name('kolhoz_test'));
        self::assertSame(64, strlen(collective_history_lock_name('kolhoz_test')));
        self::assertNotSame(collective_history_lock_name('kolhoz_test'), collective_history_lock_name('kolhoz_test_other'));
    }

    public function testGosLockRejectsAbsentMembershipOrTransaction(): void
    {
        $process = proc_open([PHP_BINARY, __DIR__ . '/../Support/collective_gos_probe.php'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        self::assertIsResource($process);
        $output = stream_get_contents($pipes[1]); $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0, proc_close($process), $error);
        self::assertSame([['fail',1],['fail',2],['ok',2],['fail',0]], json_decode($output, true, 512, JSON_THROW_ON_ERROR));
    }

    public function testInvalidSumIsRejected(): void
    {
        $this->expectException(RuntimeException::class);
        collective_clamp_total('not a number');
    }
}
