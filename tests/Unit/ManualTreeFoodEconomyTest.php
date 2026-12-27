<?php
final class ManualTreeFoodEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/workers/tree_food.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testFoodAndAnimalStateRollBackTogether(): void
    {
        $this->assertSame(['0','21','1002','1',['2']],$this->action('single'));
        $this->assertSame(['3','20','1000','0',[]],$this->action('single_fail_stock'));
        $this->assertSame(['0','21','1002','1',['2']],$this->action('all'));
        $this->assertSame(['3','20','1000','0',[]],$this->action('all_fail_stock'));
        $this->assertSame(['3','20','1000','0',[]],$this->action('single_fail_rating'));
        $this->assertSame(['3','20','1000','0',[]],$this->action('all_fail_rating'));
        $this->assertSame(['0','21','1000','1',['0']],$this->action('single_zero'));
        $this->assertSame(['0','21','1000','1',['0']],$this->action('all_zero'));
        $this->assertSame(['0','21','1003','1',['3']],$this->action('single_vet'));
        $this->assertSame(['0','21','1004','1',['4']],$this->action('all_vet'));
    }
}
