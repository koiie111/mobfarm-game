<?php
final class ManualCleanEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/workers/manual_clean.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testCleanupAndPaymentRollbackTogether(): void
    {
        $this->assertSame(['180','3','0','0'],$this->action('farm'));
        $this->assertSame(['200','2','5','5'],$this->action('farm_fail_ground'));
        $this->assertSame(['200','2','5','5'],$this->action('farm_fail_user'));
        $this->assertSame(['1','2','5','5'],$this->action('farm_low'));
        $this->assertSame(['200','3','0','0'],$this->action('farm_expired'));
        $this->assertSame(['200','3','0','0'],$this->action('cellar'));
        $this->assertSame(['200','2','5','7'],$this->action('cellar_fail_ground'));
        $this->assertSame(['200','2','5','7'],$this->action('cellar_fail_user'));
    }
}
