<?php
// ECO-02: minus_* / plus_* / plusa_* остались с прежними именами и возвращаемым значением,
// но пишут баланс атомарно (SET cur = cur ± ?), а не из PHP-снимка.

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../inc/db.php';
require_once __DIR__ . '/../../inc/lib/wallet.php';
require_once __DIR__ . '/../../inc/functions.php';

final class WalletHelpersTest extends TestCase
{
    private const UID = 3;
    private const OTHER = 4;
    private array $saved = [];

    protected function setUp(): void
    {
        $this->assertNotFalse(db_connect(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME));
        foreach ([self::UID, self::OTHER] as $uid) {
            $this->saved[$uid] = db_row('SELECT `money`, `rubies`, `euro`, `zkl`, `almaz`, `rating` FROM `kolhoz_user` WHERE `id` = ?', [$uid]);
            $this->assertNotNull($this->saved[$uid], "нет тестового игрока $uid");
        }
        $GLOBALS['ku'] = ['id' => self::UID];
        $GLOBALS['ank'] = ['id' => self::OTHER];
    }

    protected function tearDown(): void
    {
        foreach ($this->saved as $uid => $row) {
            $set = [];
            foreach ($row as $col => $_) {
                $set[] = "`$col` = ?";
            }
            db_exec('UPDATE `kolhoz_user` SET ' . implode(', ', $set) . ' WHERE `id` = ?', [...array_values($row), $uid]);
        }
        unset($GLOBALS['ku'], $GLOBALS['ank']);
    }

    private function set(int $uid, string $cur, string $value): void
    {
        db_exec("UPDATE `kolhoz_user` SET `$cur` = ? WHERE `id` = ?", [$value, $uid]);
    }

    private function get(int $uid, string $cur): string
    {
        return test_amount(db_val("SELECT `$cur` FROM `kolhoz_user` WHERE `id` = ?", [$uid]));
    }

    public function testMinusAndPlusReturnNewValueAndWriteIt(): void
    {
        $this->set(self::UID, 'money', '1000');
        $this->assertEquals(700, minus_money(300));
        $this->assertSame('700', $this->get(self::UID, 'money'));
        $this->assertEquals(750, plus_money(50));
        $this->assertSame('750', $this->get(self::UID, 'money'));
    }

    public function testStaleSnapshotDoesNotOverwriteConcurrentChange(): void
    {
        // снимок $ku прочитан до того, как другой запрос начислил 500; старый код затирал бы это начисление
        $GLOBALS['ku']['money'] = '1000';
        $this->set(self::UID, 'money', '1500');
        $this->assertEquals(1400, minus_money(100));
        $this->assertSame('1400', $this->get(self::UID, 'money'));
        $this->assertSame('1400', test_amount($GLOBALS['ku']['money']), 'снимок обновляется');
    }

    public function testTwoPrizesInOneRequestAddUp(): void
    {
        $this->set(self::UID, 'rubies', '10');
        $GLOBALS['ku']['rubies'] = '10';
        plus_rubies(5);
        plus_rubies(7);
        $this->assertSame('22', $this->get(self::UID, 'rubies'));
    }

    public function testMinusCannotBreakNonnegativeBalanceConstraint(): void
    {
        $this->set(self::UID, 'euro', '5');
        try {minus_euro(10); self::fail('negative balance accepted');}
        catch (mysqli_sql_exception $e) {self::assertSame(3819,$e->getCode());}
        catch (RuntimeException $e) {self::assertContains($e->getMessage(),['Не удалось точно изменить баланс','Запрос к базе данных привёл к потере данных','Не удалось выполнить запрос к базе данных']);}
        $this->assertSame('5', $this->get(self::UID, 'euro'));
    }

    public function testEmptyAndExponentValues(): void
    {
        db_exec('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `money` VARCHAR(70)) ENGINE=InnoDB');
        try {
            db_exec("INSERT INTO `kolhoz_user` VALUES (3, '')");
            $this->assertEquals(10, plus_money(10));
            $this->set(self::UID, 'money', '1.0E+15');
            $this->assertEquals(999999999999999, minus_money(1));
            $this->assertSame('999999999999999', $this->get(self::UID, 'money'));
        } finally {
            db_exec('DROP TEMPORARY TABLE `kolhoz_user`');
        }
    }

    public function testFractionalRatingIsKept(): void
    {
        $this->set(self::UID, 'rating', '100.5');
        $this->assertEquals(101.0, plus_rating(0.5));
        $this->assertSame('101', $this->get(self::UID, 'rating'));
        $this->assertEquals(101.25, plus_rating(0.25));
        $this->assertSame('101.25', $this->get(self::UID, 'rating'));
    }

    public function testPlusaTouchesOtherUserOnly(): void
    {
        $this->set(self::UID, 'money', '100');
        $this->set(self::OTHER, 'money', '200');
        $this->assertEquals(250, plusa_money(50));
        $this->assertSame('250', $this->get(self::OTHER, 'money'));
        $this->assertSame('100', $this->get(self::UID, 'money'));
        $this->set(self::OTHER, 'rubies', '1');
        $this->assertEquals(4, plusa_rubies(3));
    }

    public function testAllHelpersExist(): void
    {
        foreach (['minus_money', 'minus_rubies', 'minus_zkl', 'minus_euro', 'plus_money', 'plus_almaz',
                  'plus_rating', 'plus_zont', 'plus_rubies', 'plusa_money', 'plusa_rubies'] as $fn) {
            $this->assertTrue(function_exists($fn), $fn);
        }
    }
}
