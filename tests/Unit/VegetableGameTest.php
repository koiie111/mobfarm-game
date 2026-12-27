<?php
final class VegetableGameTest extends \PHPUnit\Framework\TestCase
{
    private function play(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/minigame/vegetable.php').' '.escapeshellarg($mode);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row=json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testInsufficientCurrentRubiesCannotBuyMove(): void
    {
        $row=$this->play('buy');
        $this->assertSame('0', $row['rubies']);
        $this->assertSame('5', $row['puly']);
    }

    public function testRewardUsesCurrentBalance(): void
    {
        $row=$this->play('win');
        $this->assertSame('45', $row['rubies']);
        $this->assertSame('4', $row['puly']);
    }

    public function testCurrentBalanceAndMovesGuardPlay(): void
    {
        $row=$this->play('loss');
        $this->assertSame('0', $row['rubies']);
        $this->assertSame('5', $row['puly']);
        $row=$this->play('ammo');
        $this->assertSame('30', $row['rubies']);
        $this->assertSame('0', $row['puly']);
    }

    public function testPurchaseAndOtherOutcomesPreserveRates(): void
    {
        $row=$this->play('buy_ok');
        $this->assertSame('5', $row['rubies']);
        $this->assertSame('105', $row['puly']);
        $row=$this->play('find');
        $this->assertSame('30', $row['rubies']);
        $this->assertSame('6', $row['puly']);
        $row=$this->play('jam');
        $this->assertSame('30', $row['rubies']);
        $this->assertSame('4', $row['puly']);
    }
}
