<?php
final class RubpadEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function claim(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/rubpad/claim.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testRewardAndRepeatAreOneAtomicClaim(): void
    {
        $this->assertSame(['130','4','recent','1',false],$this->claim(''));
        $this->assertSame(['130','4','recent','1',false],$this->claim('repeat'));
        $this->assertSame(['110','2','recent','1',false],$this->claim('new'));
        $this->assertSame(['10100','1','recent','1',false],$this->claim('seventh'));
        $this->assertSame(['100','3','old','1',false],$this->claim('boundary'));
    }
    public function testFailedProgressUpdateRollsBackReward(): void
    {
        $this->assertSame(['100','3','old','1',false],$this->claim('fail'));
        $this->assertSame(['100','3','old','1',true],$this->claim('view'));
    }
}
