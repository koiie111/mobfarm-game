<?php
final class PetEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/pet/action.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testPetSpendsRequireCurrentFundsAndPreserveThreshold(): void
    {
        $this->assertSame(['5','old','0','0','0'],$this->action('name_low'));
        $this->assertSame(['5','old','0','0','0'],$this->action('feed_low'));
        $this->assertSame(['5000','old','0','0','0'],$this->action('water_threshold'));
        $this->assertSame(['1000','old','0','0','0'],$this->action('name_threshold'));
        $r=$this->action('feed_notready'); $this->assertSame('6000',$r[0]); $this->assertSame('0',$r[2]);
        $this->assertSame(['5000','new','0','0','0'],$this->action('name'));
        $r=$this->action('feed'); $this->assertSame('1000',$r[0]); $this->assertSame('200',$r[2]); $this->assertGreaterThan(time(),(int)$r[3]);
        $r=$this->action('water'); $this->assertSame('1000',$r[0]); $this->assertSame('100',$r[2]); $this->assertGreaterThan(time(),(int)$r[4]);
    }
    public function testPetUpdateFailureRollsBackPayment(): void
    {
        $this->assertSame(['6000','old','0','0','0'],$this->action('feed_fail'));
    }
}
