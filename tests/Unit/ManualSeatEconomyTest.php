<?php
final class ManualSeatEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/workers/manual_seat.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testCellarPlantingWithoutCollectiveOrder(): void
    {
        $this->assertSame(['190','1002','5','20'], $this->action('cellar_strict'));
        $this->assertSame(['190','1004','5','20'], $this->action('cellar_strict_order'));
    }

    public function testPurchaseAndPlantingRollbackTogether(): void
    {
        foreach (['farm','cellar'] as $kind) {
            $this->assertSame(['190','1002','5',$kind==='farm'?'22':'20'],$this->action($kind));
            $this->assertSame(['200','1000','0','20'],$this->action($kind.'_fail_ground'));
            $this->assertSame(['200','1000','0','20'],$this->action($kind.'_fail_rating'));
            if ($kind==='farm') $this->assertSame(['200','1000','0','20'],$this->action($kind.'_fail_day'));
            $this->assertSame(['1','1000','0','20'],$this->action($kind.'_low'));
        }
    }
}
