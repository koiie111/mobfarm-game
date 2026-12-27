<?php
final class CatGameTest extends \PHPUnit\Framework\TestCase
{
    private function play(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/cat/run.php').' '.escapeshellarg($mode);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row=json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testInsufficientCurrentBalanceGivesNoRewards(): void
    {
        $row=$this->play('balance');
        $this->assertSame('1', $row['money']);
        $this->assertSame('100', $row['rubies']);
        $this->assertSame('0', $row['rating']);
    }

    public function testRewardsAccumulateOnCurrentBalances(): void
    {
        $row=$this->play('rewards');
        $this->assertSame('100900', $row['money']);
        $this->assertSame('210', $row['rubies']);
        $this->assertSame('3100', $row['rating']);
    }

    public function testTimePrizeExtendsCurrentTimer(): void
    {
        $row=$this->play('timer');
        $this->assertSame('2000003700', $row['time_shmel']);
    }

    public function testCollectiveFailureRollsBackCostAndRewards(): void
    {
        $row=$this->play('fail');
        $this->assertSame('500', $row['money']);
        $this->assertSame('100', $row['rubies']);
        $this->assertSame('0', $row['rating']);
    }
}
