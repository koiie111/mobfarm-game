<?php
final class ElysiumPlanetTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $planet, string $action, string $mode = ''): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/elysium/planet.php').' '.escapeshellarg($planet).' '.escapeshellarg($action).' '.escapeshellarg($mode);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row=json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testLargeShipPricesAreExactForBothStorageTypes(): void
    {
        foreach (['', 'decimal'] as $storage) {
            $row=$this->action('one', 'new_spaceship', $storage);
            $this->assertSame('1', $row['money']);
            $this->assertSame(2, $row['ships']);
            $row=$this->action('two', 'new_spaceship', $storage);
            $this->assertSame('1', $row['rubies']);
            $this->assertSame(2, $row['ships']);
        }
    }

    public function testStaleFundsCannotPurchaseShipOrStart(): void
    {
        foreach (['one', 'two'] as $planet) {
            foreach (['new_spaceship', 'product', 'acceleration'] as $action) {
                $row=$this->action($planet, $action, 'balance');
                $this->assertSame('1', $row['money']);
                $this->assertSame('1', $row['rubies']);
                $this->assertSame('1', $row['euro']);
                $this->assertSame(1, $row['ships']);
                if ($action === 'product') $this->assertSame('0', $row['ship']['product']);
                if ($action === 'acceleration') $this->assertSame('0', $row['ship']['acceleration']);
            }
        }
    }

    public function testAlreadyCollectedShipCannotAwardTwice(): void
    {
        foreach (['one', 'two'] as $planet) {
            $row=$this->action($planet, 'extraction', 'race');
            $this->assertSame('20000000000000000001', $row['money']);
            $this->assertSame('20000000000000001', $row['rubies']);
            $this->assertSame('100', $row['rating']);
            $this->assertSame('0', $row['ship']['results']);
        }
    }

    public function testHarvestKeepsLargeBalancesExact(): void
    {
        $row=$this->action('one', 'extraction');
        $this->assertSame('20300000000000000001', $row['money']);
        $this->assertSame('1000000000100', $row['rating']);
        $this->assertSame('1', $row['ship']['results']);
        $row=$this->action('two', 'extraction');
        $this->assertSame('20300000000000001', $row['rubies']);
        $this->assertSame('1000000000100', $row['rating']);
        $this->assertSame('1', $row['ship']['results']);
    }

    public function testLaunchAndAccelerationKeepTheirPrices(): void
    {
        foreach (['one', 'two'] as $planet) {
            $row=$this->action($planet, 'product');
            $this->assertSame('19999999980000001', $row['rubies']);
            $this->assertSame('1', $row['ship']['product']);
            $row=$this->action($planet, 'acceleration');
            $this->assertSame('80', $row['euro']);
            $this->assertSame('1', $row['ship']['acceleration']);
        }
    }

    public function testOverflowRestoresHarvestAndBalance(): void
    {
        foreach (['one', 'two'] as $planet) {
            $row=$this->action($planet, 'extraction', 'overflow');
            $this->assertSame(str_repeat('9', 65), $row[$planet === 'one' ? 'money' : 'rubies']);
            $this->assertSame('1', $row['ship']['product']);
            $this->assertSame('0', $row['ship']['results']);
            $this->assertSame('100', $row['rating']);
        }
    }

    public function testDisplayedPriceUsesExactDigits(): void
    {
        $row=$this->action('one', 'view');
        $this->assertStringContainsString('20 000 000 000 000 000 000 монет', $row['html']);
        $row=$this->action('two', 'view');
        $this->assertStringContainsString('20 000 000 000 000 000 рубинов', $row['html']);
    }
    public function testCalendarDoublesExactExperienceWithoutChangingOtherRewards(): void
    {
        foreach (['one', 'two'] as $planet) {
            $row=$this->action($planet, 'extraction', 'double');
            self::assertSame('2000000000100', $row['rating']);
            self::assertSame('1', $row['ship']['results']);
        }
    }

    public function testUniversalBonusesAreAddedBeforeCalendar(): void
    {
        foreach (['one','two'] as $planet) {
            $row=$this->action($planet,'extraction','boost');
            self::assertSame('13000000000100',$row['rating']);
        }
    }

}
