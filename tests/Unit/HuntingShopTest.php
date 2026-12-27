<?php
require_once __DIR__ . '/../../inc/db.php';

final class HuntingShopTest extends \PHPUnit\Framework\TestCase
{
    private array $saved;
    private int $huntId;

    protected function setUp(): void
    {
        HttpTestCase::resetDb();
        $this->assertNotFalse(db_connect(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME));
        $this->saved = db_row('SELECT `money`, `rubies` FROM `kolhoz_user` WHERE `id` = 3');
        db_exec('UPDATE `kolhoz_user` SET `money` = 1000000, `rubies` = 1000 WHERE `id` = 3');
        db_exec('INSERT INTO `oxota` (`ids`, `time_s`, `date_r`, `patron`) VALUES (3, 1, 1, 10)');
        $this->huntId = (int)$GLOBALS['db']->insert_id;
    }

    protected function tearDown(): void
    {
        db_exec('DELETE FROM `oxota` WHERE `id` = ?', [$this->huntId]);
        db_exec('UPDATE `kolhoz_user` SET `money` = ?, `rubies` = ? WHERE `id` = 3', [$this->saved['money'], $this->saved['rubies']]);
    }

    private function buy(int $action, ?int $newBalance = null): void
    {
        $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../Support/hunting/shop.php') . ' ' . $action;
        if ($newBalance !== null) $cmd .= ' ' . $newBalance;
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
    }

    public function testTwoRubyPackagesAccumulateAndChargeTheirPrices(): void
    {
        $this->buy(1);
        $this->buy(2);
        $this->assertSame(851, (int)db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id` = 3'));
        $this->assertSame('40', (string)db_val('SELECT `patron` FROM `oxota` WHERE `id` = ?', [$this->huntId]));
    }

    public function testStaleBalanceCannotPurchaseRubyOrCoinPackage(): void
    {
        $this->buy(1, 1);
        $this->assertSame(1, (int)db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id` = 3'));
        $this->assertSame('10', (string)db_val('SELECT `patron` FROM `oxota` WHERE `id` = ?', [$this->huntId]));
        db_exec('UPDATE `kolhoz_user` SET `money` = 1000000 WHERE `id` = 3');
        $this->buy(11, 1);
        $this->assertSame(1, (int)db_val('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3'));
        $this->assertSame('10', (string)db_val('SELECT `patron` FROM `oxota` WHERE `id` = ?', [$this->huntId]));
    }

    public function testAllPackagesRetainTheirPricesAndQuantities(): void
    {
        foreach ([[50, 10], [99, 20], [150, 30], [198, 40], [250, 50], [300, 60], [350, 70], [400, 80], [450, 90], [499, 100], [500000, 20]] as $index => [$price, $ammo]) {
            db_exec('UPDATE `kolhoz_user` SET `money` = 1000000, `rubies` = 1000 WHERE `id` = 3');
            db_exec('UPDATE `oxota` SET `patron` = 10 WHERE `id` = ?', [$this->huntId]);
            $this->buy($index + 1);
            $column = $index === 10 ? 'money' : 'rubies';
            $this->assertSame(($index === 10 ? 1000000 : 1000) - $price, (int)db_val("SELECT `$column` FROM `kolhoz_user` WHERE `id` = 3"));
            $this->assertSame(10 + $ammo, (int)db_val('SELECT `patron` FROM `oxota` WHERE `id` = ?', [$this->huntId]));
        }
    }

    public function testMissingHunterRollsBackPayment(): void
    {
        db_exec('DELETE FROM `oxota` WHERE `id` = ?', [$this->huntId]);
        $this->buy(1);
        $this->assertSame(1000, (int)db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id` = 3'));
    }
}
