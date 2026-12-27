<?php
final class ShopHireEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function hire(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/shop/hire.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testHireExtendsCurrentTimerAndRollsBack(): void
    {
        $this->assertSame(['97','13800'],$this->hire('gardener'));
        $this->assertSame(['86','13800'],$this->hire('trofim'));
        $this->assertSame(['86','13800'],$this->hire('workman'));
        $this->assertSame(['1','3000'],$this->hire('gardener_low'));
        $this->assertSame(['100','3000'],$this->hire('gardener_fail'));
    }
}
