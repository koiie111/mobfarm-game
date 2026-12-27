<?php
final class MineHarvestEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function harvest(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/mine/harvest.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testSingleAndAllPreserveCurrentResources(): void
    {
        $this->assertSame(['160','240','380','400','9.80','1'],$this->harvest('single'));
        $this->assertSame(['170','250','370','420','9.60','2'],$this->harvest('all'));
        $this->assertSame(['10','230','380','400','9.80','1'],$this->harvest('no_stock'));
        $this->assertSame(['160','240','380','400','9.80','1','600'],$this->harvest('single_gos'));
        $this->assertSame(['170','250','370','420','9.60','2','1200'],$this->harvest('all_gos'));
        $this->assertSame(['150','230','370','400','9.80','0','0'],$this->harvest('single_gos_missing_member'));
        $this->assertSame(['150','230','370','400','9.80','0','0'],$this->harvest('all_gos_missing_member'));
    }
    public function testBulkOrderOptionalFieldsAndMatchingBonus(): void
    {
        $ordinary=['170','250','370','420','9.60','2','0'];
        $this->assertSame($ordinary,$this->harvest('all_gos_absent'));
        $this->assertSame($ordinary,$this->harvest('all_gos_mismatch'));
        $this->assertSame(['170','250','370','420','9.60','2','1200'],$this->harvest('all_gos_no_type'));
        $this->assertSame(['170','250','370','420','9.60','2','2400'],$this->harvest('all_gos_double'));
    }
    public function testStorageFailureRollsBackMineAndCounters(): void
    {
        $this->assertSame(['150','230','370','400','9.80','0'],$this->harvest('single_fail'));
        $this->assertSame(['150','230','370','400','9.80','0'],$this->harvest('all_fail'));
        $this->assertSame([str_repeat('9',65),'230','370','400','9.80','0'],$this->harvest('wide'));
        $this->assertSame(['150','230','370','400','9.80','0'],$this->harvest('huge'));
    }
}
