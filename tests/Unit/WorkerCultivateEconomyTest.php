<?php
final class WorkerCultivateEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/workers/cultivate.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testCultivationAndRatingRollBackTogether(): void
    {
        $this->assertSame(['1010','2','20'],$this->action('gardener'));
        $this->assertSame(['1000','0','20'],$this->action('gardener_fail_ground'));
        $this->assertSame(['1000','0','20'],$this->action('gardener_fail_rating'));
        $this->assertSame(['1010','2','20'],$this->action('gardener_repeat'));
        $this->assertSame(['1010','2','20'],$this->action('trofim'));
        $this->assertSame(['1000','0','20'],$this->action('trofim_fail_ground'));
        $this->assertSame(['1000','0','20'],$this->action('trofim_fail_rating'));
        $this->assertSame(['1010','2','20'],$this->action('trofim_repeat'));
    }
}
