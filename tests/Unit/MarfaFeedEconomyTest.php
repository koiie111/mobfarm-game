<?php
final class MarfaFeedEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function feed(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/workers/marfa.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testFeedConsumesOnlyAvailableStockAndKeepsExistingExperience(): void
    {
        $this->assertSame(['0','21','1002','1',['2','2']],$this->feed(''));
        $r=$this->feed('repeat'); $this->assertSame(['0','21','1002','1'],array_slice($r,0,4));
        $r=$this->feed('empty'); $this->assertSame(['0','20','1000','0'],array_slice($r,0,4));
    }
    public function testFailedStockWriteRollsBackGroundAndExperience(): void
    {
        $this->assertSame(['3','20','1000','0',[]],$this->feed('fail'));
    }
}
