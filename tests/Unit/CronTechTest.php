<?php
use PHPUnit\Framework\TestCase;

final class CronTechTest extends TestCase
{
    public function testEachGardenerUsesCurrentPlayersTech(): void
    {
        foreach (['g1', 'g2', 'g3'] as $cron) {
            foreach ([false, true] as $reverse) {
                $env = $reverse ? 'CRON_REVERSE=1 ' : '';
                $cmd = $env . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../Support/cron_tech/run.php') . ' ' . escapeshellarg($cron);
                exec($cmd, $output, $status);
                $this->assertSame(0, $status);
                $this->assertSame(['1' => 20, '2' => 5], json_decode(implode("\n", $output), true));
                $output = [];
            }
        }
    }
}
