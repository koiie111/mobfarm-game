<?php
final class HistoryCleaningTest extends \PHPUnit\Framework\TestCase
{
    private function runCleaning(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/profile/history.php').' '.escapeshellarg($mode);
        exec($cmd, $output, $status); $this->assertSame(0, $status);
        $row=json_decode(implode("\n", $output), true); $this->assertIsArray($row); return $row;
    }
    public function testCurrentBalanceAndOwnership(): void
    {
        $this->assertSame(['1','1','1'], $this->runCleaning('balance'));
        $this->assertSame(['50','0','1'], $this->runCleaning(''));
    }
    public function testFailedDeleteRollsBackPayment(): void
    {
        $this->assertSame(['150','1','1'], $this->runCleaning('fail'));
    }
}
