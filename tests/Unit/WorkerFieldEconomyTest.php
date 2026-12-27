<?php
final class WorkerFieldEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/workers/field.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testGardenerSeedAndSoilAreAtomic(): void
    {
        $this->assertSame(['180','1004','2','20'],$this->action('gardener_seed'));
        $this->assertSame(['180','1004','2','22'],$this->action('gardener_soil'));
        $this->assertSame(['1','1000','0','20'],$this->action('gardener_seed_low'));
        $this->assertSame(['200','1000','0','20'],$this->action('gardener_seed_fail'));
        $this->assertSame(['200','1000','0','20'],$this->action('gardener_soil_fail'));
        $this->assertSame(['200','1000','0','20'],$this->action('gardener_seed_negative'));
    }
    public function testTrofimSeedAndSoilAreAtomic(): void
    {
        $this->assertSame(['180','1004','2','20'],$this->action('trofim_seed'));
        $this->assertSame(['180','1004','2','20'],$this->action('trofim_soil'));
        $this->assertSame(['1','1000','0','20'],$this->action('trofim_seed_low'));
        $this->assertSame(['200','1000','0','20'],$this->action('trofim_seed_fail'));
        $this->assertSame(['200','1000','0','20'],$this->action('trofim_soil_fail'));
        $this->assertSame(['200','1000','0','20'],$this->action('trofim_seed_negative'));
    }
}
