<?php
final class PondEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function purchase(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/f_myfarm/new_ground.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testNewPondRequiresCurrentBalanceAndRollsBackOnFailure(): void
    {
        $this->assertSame(['90','5'],$this->purchase(''));
        $this->assertSame(['5','4'],$this->purchase('low'));
        $this->assertSame(['100','4'],$this->purchase('fail'));
    }
    private function work(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/f_myfarm/work.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testCultivationAndWateringCreditEachPond(): void
    {
        $this->assertSame(['1001','1','0'],$this->work('cultivate'));
        $this->assertSame(['1002','2','0'],$this->work('cultivate_all'));
        $this->assertSame(['1005','2','1'],$this->work('water'));
        $this->assertSame(['1010','2','2'],$this->work('water_all'));
    }
    public function testWorkRollsBackIfRewardFails(): void
    {
        $this->assertSame(['1000','0','0'],$this->work('cultivate_fail'));
        $this->assertSame(['1000','2','0'],$this->work('water_fail'));
    }

    private function seat(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/f_myfarm/seat.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testStockingChargesOnlyCurrentEligiblePonds(): void
    {
        $this->assertSame(['190','1002','1'],$this->seat('single'));
        $this->assertSame(['180','1004','2'],$this->seat('all'));
        $this->assertSame(['1','1000','0'],$this->seat('single_low'));
        $this->assertSame(['1','1000','0'],$this->seat('all_low'));
    }
    public function testStockingFailureRollsBackAll(): void
    {
        $this->assertSame(['200','1000','0'],$this->seat('single_fail'));
        $this->assertSame(['200','1000','0'],$this->seat('all_fail'));
        $this->assertSame(['200','1000','0'],$this->seat('single_negative'));
        $this->assertSame(['200','1000','0'],$this->seat('all_negative'));
    }

    private function soil(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/f_myfarm/soil.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testFeedingPondsUsesCurrentBalanceAndEligiblePonds(): void
    {
        $this->assertSame(['190','1002','1'],$this->soil('single'));
        $this->assertSame(['180','1004','2'],$this->soil('all'));
        $this->assertSame(['1','1000','0'],$this->soil('single_low'));
        $this->assertSame(['1','1000','0'],$this->soil('all_low'));
    }
    public function testFeedingUsesExactLargePrice(): void
    {
        $this->assertSame(['1553255926290448384','1004','2'],$this->soil('all_large'));
        $this->assertSame(['10776627963145224192','1002','1'],$this->soil('single_large'));
    }
    public function testFeedingFailureRollsBackAll(): void
    {
        $this->assertSame(['200','1000','0'],$this->soil('single_fail'));
        $this->assertSame(['200','1000','0'],$this->soil('all_fail'));
    }

    private function clean(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/f_myfarm/clean.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testPondCleaningUsesCurrentFundsAndRollsBack(): void
    {
        $this->assertSame(['80','3','0'],$this->clean('paid'));
        $this->assertSame(['100','3','0'],$this->clean('free'));
        $this->assertSame(['5','2','1'],$this->clean('low'));
        $this->assertSame(['100','2','1'],$this->clean('fail'));
    }

}
