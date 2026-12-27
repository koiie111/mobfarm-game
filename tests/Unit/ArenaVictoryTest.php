<?php
final class ArenaVictoryTest extends \PHPUnit\Framework\TestCase
{
    private function victory(string $mode = ''): array
    {
        $cmd = escapeshellarg(PHP_BINARY) . ' -d display_errors=0 -d log_errors=0 ' . escapeshellarg(__DIR__ . '/../Support/arena/victory.php') . ' ' . escapeshellarg($mode);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row = json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testVictoryGrantsRewardOnce(): void
    {
        $row = $this->victory();
        $this->assertSame('312', $row['rating']);
        $this->assertSame('106', $row['money']);
        $this->assertSame('3', $row['arena_win']);
    }

    public function testFinishedBattleCannotGrantRewardAgain(): void
    {
        $row = $this->victory('race');
        $this->assertSame('100', $row['rating']);
        $this->assertSame('100', $row['money']);
        $this->assertSame('2', $row['arena_win']);
    }

    public function testCleanupFailureRollsBackRewardAndBattle(): void
    {
        $row = $this->victory('fail_cleanup');
        $this->assertSame('100', $row['rating']);
        $this->assertSame('100', $row['money']);
        $this->assertSame('2', $row['arena_win']);
        $this->assertSame(1, $row['battles']);
    }

    public function testFailureRollsBackRewardAndBattle(): void
    {
        $row = $this->victory('fail');
        $this->assertSame('100', $row['rating']);
        $this->assertSame('100', $row['money']);
        $this->assertSame('2', $row['arena_win']);
        $this->assertSame(1, $row['battles']);
    }
}
