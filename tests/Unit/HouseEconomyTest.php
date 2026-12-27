<?php
final class HouseEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function upgrade(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/house/upgrade.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return array_values($row);
    }
    public function testExactPricesAndCurrentMaterials(): void
    {
        $this->assertSame(['1','0','0','0','0'],$this->upgrade(''));
        $this->assertSame(['0','0','0','0','0'],$this->upgrade('empty'));
        $this->assertSame(['0','0','100','0','0'],$this->upgrade('stale'));
        $this->assertSame(['1','50','100','0','0'],$this->upgrade('stale_level'));
        $this->assertSame(['2','400','200','0','0'],$this->upgrade('missing_brick'));
        $this->assertSame(['1',str_repeat('9',62).'50','0','0','0'],$this->upgrade('wide'));
        $this->assertSame(['6','0','0','0','0'],$this->upgrade('level5'));
        $this->assertSame(['0','50','100','0','0'],$this->upgrade('fail'));
    }
}
