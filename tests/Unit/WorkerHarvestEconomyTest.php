<?php
final class WorkerHarvestEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/workers/harvest.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testHarvestAndStockRollBackTogether(): void
    {
        $this->assertSame(['1020','2','40','25','1'],$this->action('gardener'));
        $this->assertSame(['1020','2','40','25','1','1200'],$this->action('gardener_gos'));
        $this->assertSame(['1000','0','20','5','1','0'],$this->action('gardener_gos_missing_member'));
        $this->assertSame(['1000','0','20','5','1'],$this->action('gardener_fail_ground'));
        $this->assertSame(['1000','0','20','5','1'],$this->action('gardener_fail_stock'));
        $this->assertSame(['1020','2','40','25',null],$this->action('gardener_unknown'));
        $this->assertSame(['1000','0','20','5','1'],$this->action('gardener_fail_rating'));
        $this->assertSame(['1030','2','40','25','1'],$this->action('gardener_repeat'));
        $this->assertSame(['1000','2','20','25','1'],$this->action('trofim'));
        $this->assertSame(['1000','2','20','45','1'],$this->action('trofim_bonus'));
        $this->assertSame(['1000','0','20','5','1'],$this->action('trofim_fail_ground'));
        $this->assertSame(['1000','0','20','5','1'],$this->action('trofim_fail_stock'));
        $this->assertSame(['1000','2','20','25',null],$this->action('trofim_unknown'));
        $this->assertSame(['1010','2','20','25','1'],$this->action('trofim_repeat'));
    }
}
