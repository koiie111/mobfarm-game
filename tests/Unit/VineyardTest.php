<?php
final class VineyardTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $action, string $mode = ''): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/vin/run.php').' '.escapeshellarg($action).' '.escapeshellarg($mode);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row=json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testStaleBalanceDoesNotBuyProductionAccelerationOrPlace(): void
    {
        foreach (['product', 'acceleration', 'new_loza'] as $action) {
            $row=$this->action($action, 'balance');
            $this->assertSame('1', $row['rubies']);
            $this->assertSame('1', $row['euro']);
            $this->assertSame(1, $row['vines']);
            $this->assertSame('0', $row['vine']['acceleration']);
        }
        $row=$this->action('product', 'balance');
        $this->assertSame('0', $row['vine']['product']);
    }

    public function testProductionAccelerationAndPlaceKeepPrices(): void
    {
        $row=$this->action('product');
        $this->assertSame('10000', $row['rubies']);
        $this->assertSame('1', $row['vine']['product']);
        $row=$this->action('acceleration');
        $this->assertSame('9980', $row['euro']);
        $this->assertSame('1', $row['vine']['acceleration']);
        $row=$this->action('new_loza');
        $this->assertSame('8000', $row['euro']);
        $this->assertSame(2, $row['vines']);
    }

    public function testAlreadyCollectedHarvestDoesNotPayAgain(): void
    {
        $row=$this->action('extraction', 'race');
        $this->assertSame('1000', $row['money']);
        $this->assertSame('100', $row['rating']);
        $this->assertSame('0', $row['vine']['results']);
    }

    public function testHarvestGrantsExistingRewards(): void
    {
        $row=$this->action('extraction');
        $this->assertSame('200001000', $row['money']);
        $this->assertSame('100000000100', $row['rating']);
        $this->assertSame('1', $row['vine']['results']);
    }
    public function testHarvestPreservesLargeFractionalBalancesAndRollsBackOverflow(): void
    {
        $row=$this->action('extraction','wide');
        $this->assertSame('1'.str_repeat('0',30).'200000000.5',$row['money']);
        $this->assertSame('1'.str_repeat('0',27).'100000000000.25',$row['rating']);
        $row=$this->action('extraction','overflow');
        $this->assertSame(str_repeat('9',59).'.5',$row['money']);
        $this->assertSame('100',$row['rating']);
        $this->assertSame('1',$row['vine']['product']);
        $this->assertSame('0',$row['vine']['results']);
    }

    public function testCalendarDoublesExactExperienceWithoutChangingMoney(): void
    {
        $row=$this->action('extraction', 'double');
        self::assertSame('200000000100', $row['rating']);
        self::assertSame('200001000', $row['money']);
        self::assertSame('1', $row['vine']['results']);
    }

    public function testUniversalBonusesAreAddedBeforeCalendar(): void
    {
        $row=$this->action('extraction','boost');
        self::assertSame('1300000000100',$row['rating']);
    }

}
