<?php
final class BulkCellarSeatEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/workers/cellar_bulk_seat.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testPurchaseAndPlantingRollbackTogether(): void
    {
        $this->assertSame(['190','1002','5','20'],$this->action('cellar'));
        $this->assertSame(['200','1000','0','20'],$this->action('cellar_fail_ground'));
        $this->assertSame(['200','1000','0','20'],$this->action('cellar_fail_rating'));
        $this->assertSame(['1','1000','0','20'],$this->action('cellar_low'));
    }
}
