<?php
final class GiftPurchaseTest extends \PHPUnit\Framework\TestCase
{
    private function buy(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/gift/run.php').' '.escapeshellarg($mode);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row=json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testStaleBalanceDoesNotCreateGift(): void
    {
        $row=$this->buy('balance');
        $this->assertSame('1', $row['money']);
        $this->assertSame(0, $row['gifts']);
    }

    public function testPaidAndFreeGift(): void
    {
        $row=$this->buy('');
        $this->assertSame('900', $row['money']);
        $this->assertSame(1, $row['gifts']);
        $row=$this->buy('free');
        $this->assertSame('1000', $row['money']);
        $this->assertSame(1, $row['gifts']);
    }

    public function testFailedInsertDoesNotCharge(): void
    {
        $row=$this->buy('fail');
        $this->assertSame('1000', $row['money']);
        $this->assertSame(0, $row['gifts']);
    }

    public function testNegativePriceCannotMintMoneyOrCreateGift(): void
    {
        $row=$this->buy('negative');
        $this->assertSame('1000', $row['money']);
        $this->assertSame(0, $row['gifts']);
    }
    public function testConfiguredAndDefaultMessageLimits(): void
    {
        foreach (['limit_ok','default_ok'] as $mode) {
            $row=$this->buy($mode); $this->assertSame('900',$row['money']); $this->assertSame(1,$row['gifts']);
        }
        foreach (['limit_long','default_long'] as $mode) {
            $row=$this->buy($mode); $this->assertSame('1000',$row['money']); $this->assertSame(0,$row['gifts']);
        }
    }

}
