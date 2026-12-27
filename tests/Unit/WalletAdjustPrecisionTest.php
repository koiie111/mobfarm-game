<?php
declare(strict_types=1);
require_once __DIR__.'/../../inc/db.php';
require_once __DIR__.'/../../inc/lib/wallet.php';
require_once __DIR__.'/../../inc/functions.php';
final class WalletAdjustPrecisionTest extends \PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        $this->assertNotFalse(db_connect(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME));
        db_exec('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `money` VARCHAR(100), `rating` VARCHAR(100)) ENGINE=InnoDB');
        db_exec("INSERT INTO `kolhoz_user` VALUES (3,'9223372036854775808','9007199254740992.5')");
        $GLOBALS['ku']=['id'=>3];
    }
    protected function tearDown(): void { db_exec('DROP TEMPORARY TABLE `kolhoz_user`'); unset($GLOBALS['ku']); }
    public function testLargeValuesAndSnapshotRemainExact(): void
    {
        $GLOBALS['ku']['money']=plus_money(1);
        $this->assertSame('9223372036854775809',$GLOBALS['ku']['money']);
        $this->assertSame('9223372036854775809',db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'));
        $GLOBALS['ku']['rating']=plus_rating('0.5');
        $this->assertSame('9007199254740993',$GLOBALS['ku']['rating']);
        $this->assertSame('9007199254740993',db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id`=3'));
        $this->assertSame('9007199254740993.5',plus_rating('5e-1'));
        db_exec("UPDATE `kolhoz_user` SET `rating`='9007199254740991' WHERE `id`=3");
        $this->assertSame('9007199254740991.5',plus_rating('.5'));
    }
    public function testSmallReturnTypesAndSignedFraction(): void
    {
        db_exec("UPDATE `kolhoz_user` SET `money`='110', `rating`='2.25' WHERE `id`=3");
        $this->assertSame(111,plus_money(1));
        $this->assertSame(1.75,plus_rating('-.5'));
    }
    public function testPrecisionAndSqlErrorsRollBack(): void
    {
        db_exec("UPDATE `kolhoz_user` SET `money`='1.0000001' WHERE `id`=3");
        try { db_tx(function () { db_exec("UPDATE `kolhoz_user` SET `rating`='7' WHERE `id`=3"); plus_money(1); }); $this->fail('Ожидалась ошибка точности'); }
        catch (\RuntimeException $e) { $this->addToAssertionCount(1); }
        $this->assertSame('9007199254740992.5',db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id`=3'));
        db_exec('UPDATE `kolhoz_user` SET `money` = 0 WHERE `id` = 3');
        db_exec('ALTER TABLE `kolhoz_user` MODIFY `money` BIGINT');
        db_exec('UPDATE `kolhoz_user` SET `money`=9223372036854775800 WHERE `id`=3');
        try { db_tx(function () { db_exec("UPDATE `kolhoz_user` SET `rating`='7' WHERE `id`=3"); plus_money(100); }); $this->fail('Ожидалось переполнение BIGINT'); }
        catch (\RuntimeException $e) { $this->addToAssertionCount(1); }
        $this->assertSame('9223372036854775800',db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'));
        $this->assertSame('9007199254740992.5',db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id`=3'));
    }
    public function testDecimalRangeAndOverflowAreExact(): void
    {
        $max=str_repeat('9',65);
        db_exec('UPDATE `kolhoz_user` SET `money` = ? WHERE `id`=3',[$max]);
        $this->assertSame($max, wallet_adjust(3, 'money', 0));
        try { wallet_adjust(3, 'money', 1); $this->fail('Ожидалось переполнение'); }
        catch (\RuntimeException $e) { $this->addToAssertionCount(1); }
        $this->assertSame($max, db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'));
        db_exec('UPDATE `kolhoz_user` SET `money` = 0 WHERE `id` = 3');
        db_exec('ALTER TABLE `kolhoz_user` MODIFY `money` DECIMAL(65,6)');
        db_exec("UPDATE `kolhoz_user` SET `money`='99999999999999999999.125' WHERE `id`=3");
        $this->assertSame('99999999999999999999.375', wallet_adjust(3, 'money', '2.5e-1'));
        $this->assertSame('99999999999999999999.375000', db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'));
        try { wallet_adjust(3, 'money', '1e-7'); $this->fail('Ожидалась ошибка точности'); }
        catch (\RuntimeException $e) { $this->addToAssertionCount(1); }
    }

}
