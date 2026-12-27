<?php
final class PasekaEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/paseka/action.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testPaymentUsesCurrentBalanceAndExtendsTime(): void
    {
        $r=$this->action('pay'); $this->assertSame('7',$r['zkl']); $this->assertSame('279200',$r['paseka_time']);
        $r=$this->action('pay_low'); $this->assertSame('1',$r['zkl']); $this->assertSame('20000',$r['paseka_time']);
    }
    public function testHiveActionsRequireCurrentFunds(): void
    {
        $r=$this->action('product'); $this->assertSame('800',$r['rubies']); $this->assertSame('1',$r['bee']['product']);
        $r=$this->action('product_low'); $this->assertSame('1',$r['rubies']); $this->assertSame('0',$r['bee']['product']);
        $r=$this->action('accel'); $this->assertSame('900',$r['rubies']); $this->assertSame('1',$r['bee']['acceleration']);
        $r=$this->action('accel_low'); $this->assertSame('1',$r['rubies']); $this->assertSame('0',$r['bee']['acceleration']);
        $r=$this->action('new'); $this->assertSame('8',$r['euro']); $this->assertSame('2',$r['hives']);
        $r=$this->action('new_low'); $this->assertSame('1',$r['euro']); $this->assertSame('1',$r['hives']);
    }
    public function testHiveWriteFailureRollsBackDebit(): void
    {
        $r=$this->action('product_fail'); $this->assertSame('1000',$r['rubies']); $this->assertSame('0',$r['bee']['product']);
    }
    public function testExtractionIsOnceOnlyAndUsesCurrentBalances(): void
    {
        foreach (['extract','extract_repeat','extract_collective'] as $mode) {
            $r=$this->action($mode); $this->assertSame('6',$r['med']); $this->assertSame('100001000',$r['rating']);
            $this->assertSame(['product'=>'0','acceleration'=>'0','results'=>'1'],$r['bee']);
            if ($mode === 'extract_collective') { $this->assertSame('160000000.000000', $r['ct_rating']); $this->assertSame('1', $r['log']); }
        }
    }
    public function testExtractionRollsBackIfHiveOrCollectiveFails(): void
    {
        foreach (['extract_fail','extract_collective_fail'] as $mode) {
            $r=$this->action($mode); $this->assertSame('5',$r['med']); $this->assertSame('1000',$r['rating']);
            $this->assertSame(['product'=>'1','acceleration'=>'0','results'=>'0'],$r['bee']);
        }
    }

}
