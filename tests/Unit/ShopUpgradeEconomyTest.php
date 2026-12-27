<?php
final class ShopUpgradeEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function upgrade(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/shop/upgrade.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testCurrentLevelFundsAndFailureAreSafe(): void
    {
        $this->assertSame(['900','1','0'],$this->upgrade(''));
        $this->assertSame(['1000','1','0'],$this->upgrade('stale'));
        $this->assertSame(['5','0','0'],$this->upgrade('low'));
        $this->assertSame(['1000','0','0'],$this->upgrade('fail'));
        $this->assertSame(['950','0','1'],$this->upgrade('fish'));
    }
}
