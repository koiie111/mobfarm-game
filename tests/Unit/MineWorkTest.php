<?php
final class MineWorkTest extends \PHPUnit\Framework\TestCase
{
    private function work(string $action, string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/mine/work.php').' '.escapeshellarg($action).' '.escapeshellarg($mode);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row=json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testInsufficientCurrentFundsCannotStart(): void
    {
        foreach (['single','all'] as $action) {
            $row=$this->work($action, 'balance');
            $this->assertSame('1', $row['money']);
            $this->assertSame('100', $row['rating']);
            $this->assertSame(0, $row['started']);
        }
    }

    public function testDiscountAndCurrentRatingForEligibleMines(): void
    {
        $row=$this->work('single', 'rating');
        $this->assertSame('420', $row['money']);
        $this->assertSame('210', $row['rating']);
        $this->assertSame(1, $row['started']);
        $row=$this->work('all', 'rating');
        $this->assertSame('340', $row['money']);
        $this->assertSame('220', $row['rating']);
        $this->assertSame(2, $row['started']);
        $this->assertSame(0, $row['other']);
    }

    public function testBulkOptionalOrderAndMatchingRatingBonus(): void
    {
        foreach (['order_absent', 'order_mismatch', 'order_no_type'] as $mode) {
            $row = $this->work('all', $mode);
            self::assertSame('120', $row['rating'], $mode);
            self::assertSame('340', $row['money'], $mode);
            self::assertSame(2, $row['started'], $mode);
        }
        $row = $this->work('all', 'order_match');
        self::assertSame('140', $row['rating']);
        self::assertSame('340', $row['money']);
        self::assertSame(2, $row['started']);
    }

    public function testBulkUsesCurrentRightsAndRequiresTheWholePayment(): void
    {
        foreach (['revoked', 'partial', 'level', 'resource'] as $mode) {
            $row = $this->work('all', $mode);
            self::assertSame($mode === 'partial' ? '159' : '500', $row['money'], $mode);
            self::assertSame('100', $row['rating'], $mode);
            self::assertSame(0, $row['started'], $mode);
        }
    }

    public function testFailedMineUpdateRollsBackPayment(): void
    {
        foreach (['single','all'] as $action) {
            $row=$this->work($action, 'fail');
            $this->assertSame('500', $row['money']);
            $this->assertSame('100', $row['rating']);
            $this->assertSame(0, $row['started']);
        }
    }
}
