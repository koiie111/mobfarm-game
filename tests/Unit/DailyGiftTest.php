<?php
final class DailyGiftTest extends \PHPUnit\Framework\TestCase
{
    private function claim(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/profile/daily_gift.php').' '.escapeshellarg($mode);
        exec($cmd,$output,$status); $this->assertSame(0,$status);
        $row=json_decode(implode("\n",$output),true); $this->assertIsArray($row); return array_values($row);
    }
    public function testOneClaimAndStaleRepeat(): void
    {
        $this->assertSame(['200010','220','1700086400','2','1700003700','100','3700'],$this->claim(''));
        $this->assertSame(['200010','20','1700086400','16','1700003700','100','3700'],$this->claim('day15'));
        $this->assertSame(['10','20','1700086400','1','1700000100','50','100'],$this->claim('repeat'));
    }
    public function testFailureRollsBackReward(): void
    {
        $this->assertSame(['10','20','0','1','1700000100','50','100'],$this->claim('fail'));
    }
}
