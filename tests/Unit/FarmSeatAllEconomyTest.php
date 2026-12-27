<?php
final class FarmSeatAllEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function seat(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/farm/seat_all.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testOnlyEligibleGroundsAreChargedAndPrizeUsesCurrentBalance(): void
    {
        $this->assertSame(['180','1004','6','2'],$this->seat(''));
        $this->assertSame(['1','1000','5','0'],$this->seat('low'));
    }
    public function testFailuresRollBackEverything(): void
    {
        $this->assertSame(['200','1000','5','0'],$this->seat('fail'));
        $this->assertSame(['200','1000',null,'0'],$this->seat('missing_zont'));
    }
    public function testCurrentPriceAndRightsAreCheckedInsideTransaction(): void
    {
        $this->assertSame(['150','1004','6','2'],$this->seat('price'));
        $this->assertSame(['30','1000','5','0','20'],$this->seat('price_low'));
    }
    public function testCurrentLevelIsRequired(): void
    {
        $this->assertSame(['200','1000','5','0'],$this->seat('level'));
    }
    public function testChangedSeederRequiresFreshSnapshot(): void
    {
        $this->assertSame(['200','1000','5','0'],$this->seat('seeder'));
    }
    public function testChangedExperienceRequiresFreshSnapshot(): void
    {
        $this->assertSame(['200','1000','5','0'],$this->seat('catalog'));
    }
    public function testDiscountKeepsFloorAndOutOfRangeCostRollsBack(): void
    {
        $this->assertSame(['182','1004','6','2'],$this->seat('discount'));
        $this->assertSame(['200','1000','5','0'],$this->seat('overflow'));
    }
    public function testLargeExactCostAndFractionalInsufficiency(): void
    {
        $this->assertSame(['1553255926290448384','1004','6','2'],$this->seat('large'));
        $this->assertSame(['19.125','1000','5','0','0.875'],$this->seat('fraction'));
    }
}
