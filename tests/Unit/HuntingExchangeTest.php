<?php
require_once __DIR__ . '/../../inc/db.php';

final class HuntingExchangeTest extends \PHPUnit\Framework\TestCase
{
    private array $saved;
    private int $huntId;

    protected function setUp(): void
    {
        HttpTestCase::resetDb();
        $this->assertNotFalse(db_connect(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME));
        $this->saved = db_row('SELECT `rating`, `level` FROM `kolhoz_user` WHERE `id` = 3');
        db_exec('UPDATE `kolhoz_user` SET `level` = 35, `rating` = 100 WHERE `id` = 3');
        db_exec('INSERT INTO `oxota` (`ids`, `time_s`, `date_r`, `patron`, `zver_a`) VALUES (3, 1, 1, 10, 100)');
        $this->huntId = (int)$GLOBALS['db']->insert_id;
    }

    protected function tearDown(): void
    {
        db_exec('DELETE FROM `oxota` WHERE `id` = ?', [$this->huntId]);
        db_exec('UPDATE `kolhoz_user` SET `rating` = ?, `level` = ? WHERE `id` = 3', [$this->saved['rating'], $this->saved['level']]);
    }

    private function exchange(int $action, ?int $newRating = null): void
    {
        $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../Support/hunting/exchange.php') . ' ' . $action;
        if ($newRating !== null) $cmd .= ' ' . $newRating;
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
    }

    public function testExchangePreservesRatingUpdatedAfterSnapshot(): void
    {
        $this->exchange(1, 1000);
        $this->assertSame(3501000, (int)db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id` = 3'));
        $this->assertSame('50', (string)db_val('SELECT `zver_a` FROM `oxota` WHERE `id` = ?', [$this->huntId]));
    }

    public function testAllExchangePricesAndRewards(): void
    {
        foreach ([['a', 50, 100000], ['b', 40, 40000], ['c', 10, 80000], ['d', 6, 50000], ['e', 3, 10000], ['f', 3, 20000], ['h', 3, 25000], ['i', 3, 33000], ['j', 3, 27000]] as $index => [$col, $count, $reward]) {
            db_exec('UPDATE `kolhoz_user` SET `rating` = 100 WHERE `id` = 3');
            db_exec("UPDATE `oxota` SET `zver_$col` = ? WHERE `id` = ?", [$count, $this->huntId]);
            $this->exchange($index + 1);
            $this->assertSame(100 + 35 * $reward, (int)db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id` = 3'));
            $this->assertSame(0, (int)db_val("SELECT `zver_$col` FROM `oxota` WHERE `id` = ?", [$this->huntId]));
            $this->exchange($index + 1);
            $this->assertSame(100 + 35 * $reward, (int)db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id` = 3'));
        }
    }
}
