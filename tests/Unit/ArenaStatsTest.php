<?php
final class ArenaStatsTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $action, ?int $balance = null): array
    {
        $cmd = escapeshellarg(PHP_BINARY) . ' -d display_errors=0 -d log_errors=0 ' . escapeshellarg(__DIR__ . '/../Support/arena/stats.php') . ' ' . escapeshellarg($action);
        if ($balance !== null) $cmd .= ' ' . $balance;
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $result = json_decode(implode("\n", $output), true);
        $this->assertIsArray($result);
        return $result;
    }

    public function testStaleBalancesCannotBuyHealingOrUpgrade(): void
    {
        $row = $this->action('hp1', 0);
        $this->assertSame('0', $row['money']);
        $this->assertSame('50', $row['arena2']);
        $row = $this->action('LinkGetOkArena1', 0);
        $this->assertSame('0', $row['rubies']);
        $this->assertSame('0', $row['arena1']);
    }

    public function testEachUpgradeAndBothHealingOptions(): void
    {
        foreach ([1 => 'arena1', 2 => 'arena2max', 3 => 'arena3', 4 => 'arena4', 5 => 'arena5'] as $number => $column) {
            $row = $this->action('LinkGetOkArena' . $number);
            $this->assertSame('9999', $row['rubies']);
            $this->assertSame($number === 2 ? '110' : '1', $row[$column]);
        }
        $row = $this->action('hp1');
        $this->assertSame('3000', $row['money']);
        $this->assertSame('60', $row['arena2']);
        $row = $this->action('hp_all');
        $this->assertSame('6500', $row['rubies']);
        $this->assertSame('100', $row['arena2']);
    }

    public function testStaleUpgradeLevelRollsBackPayment(): void
    {
        $cmd = escapeshellarg(PHP_BINARY) . ' -d display_errors=0 -d log_errors=0 ' . escapeshellarg(__DIR__ . '/../Support/arena/stats.php') . ' LinkGetOkArena1 10000 changed';
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row = json_decode(implode("\n", $output), true);
        $this->assertSame('9', $row['arena1']);
        $this->assertSame('10000', $row['rubies']);
    }
}
