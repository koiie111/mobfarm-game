<?php
final class StationRefuelTest extends \PHPUnit\Framework\TestCase
{
    private function refuel(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/station/refuel.php').' '.escapeshellarg($mode);
        exec($cmd,$output,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$output),true); $this->assertIsArray($row); return $row;
    }
    public function testPartialFullAndStaleBalance(): void
    {
        $this->assertSame(['500.5','1'],$this->refuel(''));
        $this->assertSame(['100.5','250'],$this->refuel('full'));
        $this->assertSame(['0.5','0'],$this->refuel('stale'));
    }
    public function testFuelFailureRollsBackDebit(): void
    {
        $this->assertSame(['1500.5','0'],$this->refuel('fail'));
        $this->assertSame(['1500.1234567','0'],$this->refuel('precision'));
    }
}
