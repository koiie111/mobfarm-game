<?php
final class ManualPondHarvestEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/warehouse/pond_atomic.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testPondHarvestRollsBackOnFailures(): void
    {
        $this->assertSame(['15','0','0','0','0'],$this->action('normal'));
        $this->assertSame(['5','0','5','0','0'],$this->action('fail_ground'));
        $this->assertSame(['5','0','5','0','0'],$this->action('fail_stock'));
        $this->assertSame(['15','0','0','0','0'],$this->action('all_normal'));
        $this->assertSame(['5','0','5','0','0'],$this->action('all_fail_ground'));
    }
}
