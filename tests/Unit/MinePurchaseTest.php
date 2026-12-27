<?php
final class MinePurchaseTest extends \PHPUnit\Framework\TestCase
{
    private function buy(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/mine/new.php').' '.escapeshellarg($mode);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row=json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testCurrentBalanceIsRequired(): void
    {
        $row=$this->buy('balance');
        $this->assertSame('1', $row['rubies']);
        $this->assertSame(4, $row['mines']);
    }

    public function testPriceFreeSlotAndLimit(): void
    {
        $row=$this->buy('initial');
        $this->assertSame('100', $row['rubies']);
        $this->assertSame(1, $row['mines']);
        $row=$this->buy('');
        $this->assertSame('90', $row['rubies']);
        $this->assertSame(5, $row['mines']);
        $row=$this->buy('free');
        $this->assertSame('100', $row['rubies']);
        $this->assertSame(50, $row['mines']);
        $row=$this->buy('limit');
        $this->assertSame('100', $row['rubies']);
        $this->assertSame(50, $row['mines']);
    }

    public function testInsertFailureRollsBackPayment(): void
    {
        $row=$this->buy('fail');
        $this->assertSame('100', $row['rubies']);
        $this->assertSame(4, $row['mines']);
    }
}
