<?php
final class TransferTest extends \PHPUnit\Framework\TestCase
{
    private function transfer(string $currency, string $mode = '', string $amount = '10'): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/transfer/run.php').' '.escapeshellarg($currency).' '.escapeshellarg($mode).' '.escapeshellarg($amount);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row=json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testCurrentFundsAndRecipientBalance(): void
    {
        foreach (['money','rubies','zkl','euro'] as $currency) {
            $row=$this->transfer($currency, 'balance');
            $this->assertSame('1', $row['sender']);
            $this->assertSame('100', $row['recipient']);
            $this->assertSame(0, $row['mail']);
            $row=$this->transfer($currency, 'recipient');
            $this->assertSame($currency === 'money' ? '989' : '990', $row['sender']);
            $this->assertSame('210', $row['recipient']);
            $this->assertSame(2, $row['mail']);
            $this->assertSame('1', $row['outgoing_read']);
        }
    }

    public function testRepeatedTransfersAndFractionalCommission(): void
    {
        foreach (['money','rubies','zkl','euro'] as $currency) {
            $row=$this->transfer($currency, 'twice');
            $this->assertSame($currency === 'money' ? '978' : '980', $row['sender']);
            $this->assertSame('120', $row['recipient']);
            $this->assertSame(4, $row['mail']);
        }
        $row=$this->transfer('money', '', '1');
        $this->assertSame('998.9', $row['sender']);
        $this->assertSame('101', $row['recipient']);
    }

    public function testMailFailureRollsBackBothBalances(): void
    {
        foreach (['money','rubies','zkl','euro'] as $currency) {
            $row=$this->transfer($currency, 'fail');
            $this->assertSame('1000', $row['sender']);
            $this->assertSame('100', $row['recipient']);
            $this->assertSame(0, $row['mail']);
        }
    }

    public function testMoneyTransferPreservesFractionalBalancesAndRejectsRounding(): void
    {
        $row=$this->transfer('money', 'fraction', '1');
        $this->assertSame('999.15', $row['sender']);
        $this->assertSame('101.25', $row['recipient']);
        foreach (['precision' => '1000.0000004', 'wide' => '1'.str_repeat('0', 59), 'integer' => '1000'] as $mode => $balance) {
            $row=$this->transfer('money', $mode, '1');
            $this->assertSame($balance, $row['sender']);
            $this->assertSame('100', $row['recipient']);
            $this->assertSame(0, $row['mail']);
        }
    }

    public function testCommissionMustBeCovered(): void
    {
        $row=$this->transfer('money', 'fee');
        $this->assertSame('10', $row['sender']);
        $this->assertSame('100', $row['recipient']);
        $this->assertSame(0, $row['mail']);
    }
}
