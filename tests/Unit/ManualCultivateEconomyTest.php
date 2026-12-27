<?php
final class ManualCultivateEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/workers/manual_cultivate.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testCellarBulkWithoutOptionalBonuses(): void
    {
        $this->assertSame(['1004','2','20','30'], $this->action('cellar_all_strict'));
        $this->assertSame(['1008','2','20','30'], $this->action('cellar_all_strict_boost'));
    }

    public function testCultivateAndExperienceRollbackTogether(): void
    {
        foreach (['farm','cellar','pond'] as $kind) foreach ([false,true] as $all) {
            $mode=$kind.($all?'_all':'');
            $expected=$all ? ['1002','2','20','30'] : ['1001','1','20','30'];
            $this->assertSame($expected,$this->action($mode));
            $this->assertSame(['1000','0','20','30'],$this->action($mode.'_fail_ground'));
            $this->assertSame(['1000','0','20','30'],$this->action($mode.'_fail_rating'));
        }
    }
}
