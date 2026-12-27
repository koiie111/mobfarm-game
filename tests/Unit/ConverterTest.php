<?php
final class ConverterTest extends \PHPUnit\Framework\TestCase
{
    private function exchange(string $action, string $mode = ''): array
    {
        $cmd = escapeshellarg(PHP_BINARY) . ' -d display_errors=0 -d log_errors=0 ' . escapeshellarg(__DIR__ . '/../Support/converter/run.php') . ' ' . escapeshellarg($action) . ' ' . escapeshellarg($mode);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row = json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testChangedBalanceDoesNotPurchaseRubiesOrMoney(): void
    {
        $row = $this->exchange('one', 'balance');
        $this->assertSame('1', $row['money']);
        $this->assertSame('0', $row['rubies']);
        $row = $this->exchange('money_one', 'balance');
        $this->assertSame('1', $row['money']);
        $this->assertSame('0', $row['rubies']);
    }

    public function testAlreadyConsumedQuotaCannotBeReused(): void
    {
        foreach (['one', 'all'] as $action) {
            $row = $this->exchange($action, 'quota');
            $this->assertSame('10000', $row['money']);
            $this->assertSame('200', $row['rubies']);
            $this->assertSame('2000000000', $row['time_obmen']);
        }
    }

    public function testExchangeRatesAndQuota(): void
    {
        foreach (['one' => [9000, 201], 'all' => [9000, 201], 'money_one' => [12000, 199], 'money_ten' => [30000, 190], 'money_all' => [210000, 100]] as $action => [$money, $rubies]) {
            $row = $this->exchange($action);
            $this->assertSame((string)$money, $row['money']);
            $this->assertSame((string)$rubies, $row['rubies']);
        }
    }

    public function testFullQuotaPreservesTimeAndRates(): void
    {
        $row = $this->exchange('one', 'full');
        $this->assertSame('9000', $row['money']);
        $this->assertSame('201', $row['rubies']);
        $this->assertSame('1999928000', $row['time_obmen']);
        $row = $this->exchange('all', 'full');
        $this->assertSame('4000', $row['money']);
        $this->assertSame('206', $row['rubies']);
        $this->assertSame('2000000000', $row['time_obmen']);
    }
    public function testWideFractionalBalancesAndOverflow(): void
    {
        $row=$this->exchange('one','wide');
        $this->assertSame(str_repeat('9',36).'000.5', $row['money']);
        $this->assertSame('1'.str_repeat('0',38).'1.25', $row['rubies']);
        $row=$this->exchange('money_one','wide');
        $this->assertSame('1'.str_repeat('0',35).'2000.5', $row['money']);
        $this->assertSame(str_repeat('9',39).'.25', $row['rubies']);
        foreach (['one','money_one'] as $action) {
            $row=$this->exchange($action,'overflow');
            $this->assertSame(str_repeat('9',59).'.5', $row['money']);
            $this->assertSame(str_repeat('9',59).'.5', $row['rubies']);
        }
    }

}
