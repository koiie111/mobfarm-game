<?php
final class ManualHarvestEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/warehouse/manual_atomic.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testManualHarvestRollsBackOnFailures(): void
    {
        $this->assertSame(['15','10','0','0','0'],$this->action('normal'));
        $this->assertSame(['5','0','5','0','0'],$this->action('fail_ground'));
        $this->assertSame(['5','0','5','0','0'],$this->action('fail_stock'));
        $this->assertSame(['5','0','5','0','0'],$this->action('fail_diamond'));
        $this->assertSame(['15','10','0','1','0'],$this->action('diamond'));
        $this->assertSame(['15','10','0','0','0'],$this->action('all_normal'));
        $this->assertSame(['5','0','5','0','0'],$this->action('all_fail_ground'));
        $this->assertSame(['5','0','5','0','0'],$this->action('all_fail_diamond'));
        $this->assertSame(['15','10','0','1','0'],$this->action('all_diamond'));
        $this->assertSame(['25','20','0','0','600'],$this->action('gos'));
        $this->assertSame(['15','10','0','0','600'],$this->action('all_gos'));
        $this->assertSame(['5','0','5','0','0'],$this->action('gos_fail_ground'));
        $this->assertSame(['5','0','5','0','0'],$this->action('gos_missing_member'));
        $this->assertSame(['5','0','5','0','0'],$this->action('all_gos_missing_member'));
    }
}
