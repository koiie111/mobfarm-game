<?php
final class ManualSoilEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/workers/manual_soil.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testMissingCellarRecipeDoesNotConsumeResources(): void
    {
        $this->assertSame(['190','1002','1','21',true], $this->action('cellar_all_unknown'));
        $this->assertSame(['200','1000','0','20',true], $this->action('cellar_unknown'));
        $this->assertSame(['1','1000','0','20',true], $this->action('cellar_all_unknown_low'));
        $this->assertSame(['200','1000','0','20',true], $this->action('cellar_all_unknown_fail_rating'));
    }

    public function testCellarFertilizerWithoutOptionalSpeedBonus(): void
    {
        $this->assertSame(['190','1002','1','21'], $this->action('cellar_strict'));
    }

    public function testCellarBulkDoesNotDependOnFieldSelection(): void
    {
        $this->assertSame(['180','1004','2','22'], $this->action('cellar_all_fieldzero'));
        $this->assertSame(['1','1000','0','20'], $this->action('cellar_all_fieldzero_low'));
        $this->assertSame(['200','1000','0','20'], $this->action('cellar_all_fieldzero_fail_ground'));
        $this->assertSame(['200','1000','0','20'], $this->action('cellar_all_fieldzero_fail_rating'));
    }

    public function testFertilizerAndChargeRollbackTogether(): void
    {
        foreach (['farm','cellar'] as $kind) foreach ([false,true] as $all) {
            $mode=$kind.($all?'_all':'');
            $this->assertSame($all?['180','1004','2','22']:['190','1002','1','21'],$this->action($mode));
            $this->assertSame(['200','1000','0','20'],$this->action($mode.'_fail_ground'));
            $this->assertSame(['200','1000','0','20'],$this->action($mode.'_fail_rating'));
            $this->assertSame(['1','1000','0','20'],$this->action($mode.'_low'));
        }
    }
}
