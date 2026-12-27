<?php
final class ProduceShopTest extends \PHPUnit\Framework\TestCase
{
    private function buy(string $kind, string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/shop/produce.php').' '.escapeshellarg($kind).' '.escapeshellarg($mode);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row=json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testInsufficientCurrentFundsDoNotBuy(): void
    {
        foreach (['plant','recipe'] as $kind) {
            $row=$this->buy($kind, 'balance');
            $this->assertSame('1', $row['money']);
            $this->assertSame('1', $row['rubies']);
            $this->assertSame(0, $row['goods']);
        }
    }

    public function testTwoPurchasesPreservePricesAndAccumulateGoods(): void
    {
        $row=$this->buy('plant', 'twice');
        $this->assertSame('400', $row['money']);
        $this->assertSame(200, $row['goods']);
        $this->assertSame('1', $row['shop']);
        $row=$this->buy('recipe', 'twice');
        $this->assertSame('540', $row['rubies']);
        $this->assertSame(1, $row['ordinary']);
        $this->assertSame(1, $row['rows']);
        $this->assertSame(200, $row['goods']);
    }

    public function testInsertFailureRollsBackPayment(): void
    {
        foreach (['plant','recipe'] as $kind) {
            $row=$this->buy($kind, 'fail');
            $this->assertSame('1000', $row['money']);
            $this->assertSame('1000', $row['rubies']);
            $this->assertSame(0, $row['goods']);
        }
    }

    public function testFreeGoodsRemainFree(): void
    {
        foreach (['plant','recipe'] as $kind) {
            $row=$this->buy($kind, 'free');
            $this->assertSame('1000', $row['money']);
            $this->assertSame('1000', $row['rubies']);
            $this->assertSame(100, $row['goods']);
        }
    }
    public function testPurchasingMarksMixedAndUnknownStock(): void
    {
        foreach (['own','unknown'] as $mode) {
            $row=$this->buy('plant', $mode);
            $this->assertSame(105, $row['goods']);
            $this->assertSame('1', $row['shop']);
        }
    }

    public function testStockWarningRollsBackPaymentAndCount(): void
    {
        foreach (['plant','recipe'] as $kind) {
            $row=$this->buy($kind, 'overflow');
            $this->assertSame('1000', $row['money']);
            $this->assertSame('1000', $row['rubies']);
            $this->assertSame(2147483640, $row['goods']);
        }
    }

}
