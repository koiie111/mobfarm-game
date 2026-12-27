<?php
final class ElysiumActivationTest extends \PHPUnit\Framework\TestCase
{
    private function activate(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/elysium/activation.php').' '.escapeshellarg($mode);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row=json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testOpeningCostsFiveThousand(): void
    {
        $row=$this->activate('');
        $this->assertSame('1000', $row['euro']);
        $this->assertSame('1', $row['elysium_open']);
    }

    public function testStaleBalanceDoesNotOpen(): void
    {
        $row=$this->activate('balance');
        $this->assertSame('1', $row['euro']);
        $this->assertSame('0', $row['elysium_open']);
    }

    public function testAlreadyOpenDoesNotChargeAgain(): void
    {
        $row=$this->activate('open');
        $this->assertSame('6000', $row['euro']);
        $this->assertSame('1', $row['elysium_open']);
    }
}
