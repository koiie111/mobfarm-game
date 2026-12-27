<?php
final class SoilCurrentEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function soil(string $domain, string $mode, bool $single=false): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/workers/soil_current.php').' '.escapeshellarg($domain).' '.escapeshellarg($mode).($single?' single':'');
        exec($cmd,$out,$status);
        self::assertSame(0,$status); $row=json_decode(implode("\n",$out),true); self::assertIsArray($row); return $row;
    }
    public function testCurrentPriceAndCurrentRights(): void
    {
        foreach (['farm','cellar'] as $domain) {
            self::assertSame(['150','1004',2,22,'0',true,false],$this->soil($domain,'price'),$domain);
            self::assertSame(['30','1000',0,20,'20',true,false],$this->soil($domain,'price_low'),$domain);
            foreach (['level','skill','skill_changed','last','rating','duration','missing','catalog_level'] as $mode) {
                self::assertSame(['200','1000',0,20,'0',true,false],$this->soil($domain,$mode),$domain.' '.$mode);
            }
        }
    }
    public function testCurrentCellarAccessLevelRequired(): void
    {
        self::assertSame(['200','1000',0,20,'0',true,false],$this->soil('cellar','cellar_level'));
    }

    public function testExactCostAndShortfall(): void
    {
        foreach (['farm','cellar'] as $domain) {
            self::assertSame(['1553255926290448384','1004',2,22,'0',true,false],$this->soil($domain,'large'),$domain);
            self::assertSame(['15','1000',0,20,'5',true,false],$this->soil($domain,'low'),$domain);
            self::assertSame(['19.125','1000',0,20,'0.875',true,false],$this->soil($domain,'fraction'),$domain);
        }
    }
    public function testMixedSetZeroPriceRepeatAndRollback(): void
    {
        foreach (['farm','cellar'] as $domain) {
            self::assertSame(['180','1004',2,22,'0',true,false],$this->soil($domain,'normal'),$domain);
            self::assertSame(['180','1004',2,22,'0',true,false],$this->soil($domain,'repeat'),$domain);
            self::assertSame(['200','1004',2,22,'0',true,false],$this->soil($domain,'zero'),$domain);
            foreach (['overflow','negative','fail_ground','fail_rating','fail_counter'] as $mode) {
                self::assertSame(['200','1000',0,20,'0',true,true],$this->soil($domain,$mode),$domain.' '.$mode);
            }
        }
    }
    public function testSharedSingleActionContract(): void
    {
        foreach (['farm','cellar'] as $domain) {
            self::assertSame(['175','1002',1,21,'0',true,false],$this->soil($domain,'price',true),$domain);
            self::assertSame(['10776627963145224192','1002',1,21,'0',true,false],$this->soil($domain,'large',true),$domain);
            self::assertSame(['200','1000',0,20,'0',true,false],$this->soil($domain,'level',true),$domain);
            self::assertSame(['200','1000',0,20,'0',true,false],$this->soil($domain,'foreign',true),$domain);
        }
    }
}
