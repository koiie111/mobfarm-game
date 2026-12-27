<?php
final class PondSoilCurrentEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function soil(string $mode, bool $single=false): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/f_myfarm/soil_current.php').' '.escapeshellarg($mode).($single?' single':'');
        exec($cmd,$out,$status);
        self::assertSame(0,$status); $row=json_decode(implode("\n",$out),true); self::assertIsArray($row); return $row;
    }
    public function testCurrentPriceAndCurrentRights(): void
    {
        self::assertSame(['150','1004',2,'0',true,false],$this->soil('price'));
        self::assertSame(['30','1000',0,'20',true,false],$this->soil('price_low'));
        foreach (['level','skill','skill_changed','last','rating','duration','missing','catalog_level'] as $mode) {
            self::assertSame(['200','1000',0,'0',true,false],$this->soil($mode),$mode);
        }
    }
    public function testCurrentAccessLevelRequired(): void
    {
        self::assertSame(['200','1000',0,'0',true,false],$this->soil('access'));
    }

    public function testExactCostAndShortfall(): void
    {
        self::assertSame(['1553255926290448384','1004',2,'0',true,false],$this->soil('large'));
        self::assertSame(['15','1000',0,'5',true,false],$this->soil('low'));
        self::assertSame(['19.125','1000',0,'0.875',true,false],$this->soil('fraction'));
    }
    public function testMixedSetZeroPriceRepeatAndRollback(): void
    {
        self::assertSame(['180','1004',2,'0',true,false],$this->soil('normal'));
        self::assertSame(['180','1004',2,'0',true,false],$this->soil('repeat'));
        self::assertSame(['200','1004',2,'0',true,false],$this->soil('zero'));
        self::assertSame(['200','1000',0,'0',true,true],$this->soil('fail_selection',true));
        foreach (['overflow','negative','fail_ground','fail_rating','fail_collective'] as $mode) {
            self::assertSame(['200','1000',0,'0',true,true],$this->soil($mode),$mode);
        }
    }
    public function testSharedSingleActionContract(): void
    {
        self::assertSame(['175','1002',1,'0',true,false],$this->soil('price',true));
        self::assertSame(['10776627963145224192','1002',1,'0',true,false],$this->soil('large',true));
        self::assertSame(['200','1000',0,'0',true,false],$this->soil('level',true));
        self::assertSame(['200','1000',0,'0',true,false],$this->soil('foreign',true));
    }
}
