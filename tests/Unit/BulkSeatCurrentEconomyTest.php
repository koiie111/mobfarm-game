<?php
final class BulkSeatCurrentEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function seat(string $domain, string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/workers/bulk_seat_current.php').' '.escapeshellarg($domain).' '.escapeshellarg($mode);
        exec($cmd,$out,$status); self::assertSame(0,$status); $row=json_decode(implode("\n",$out),true); self::assertIsArray($row); return $row;
    }
    public function testCurrentPriceAndFullShortfall(): void
    {
        foreach (['cellar','pond'] as $domain) {
            self::assertSame(['150','1004','5,5,0,9,0','0'],$this->seat($domain,'price'),$domain);
            self::assertSame(['30','1000','0,0,0,9,0','20'],$this->seat($domain,'price_low'),$domain);
        }
    }
    public function testCurrentRightsAndCatalogRequired(): void
    {
        foreach (['cellar','pond'] as $domain) foreach (['level','seeder','last','catalog'] as $mode) {
            self::assertSame(['200','1000','0,0,0,9,0','0'],$this->seat($domain,$mode),$domain.' '.$mode);
        }
    }
    public function testExactLargePricesAndFractionalShortfall(): void
    {
        foreach (['cellar','pond'] as $domain) {
            self::assertSame(['1553255926290448384','1004','5,5,0,9,0','0'],$this->seat($domain,'large'),$domain);
            self::assertSame(['19.125','1000','0,0,0,9,0','0.875'],$this->seat($domain,'fraction'),$domain);
        }
    }
    public function testMixedSetDiscountAndRollback(): void
    {
        foreach (['cellar','pond'] as $domain) {
            self::assertSame(['182','1004','5,5,0,9,0','0'],$this->seat($domain,'discount'),$domain);
            foreach (['overflow','fail_ground','fail_rating'] as $mode) self::assertSame(['200','1000','0,0,0,9,0','0'],$this->seat($domain,$mode),$domain.' '.$mode);
        }
    }
}
