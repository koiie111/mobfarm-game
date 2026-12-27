<?php
declare(strict_types=1);
require_once __DIR__ . '/../../inc/db.php';
require_once __DIR__ . '/../../inc/lib/wallet.php';

final class BigWalletTest extends \PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        $this->assertNotFalse(db_connect(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME));
        db_exec('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `money` VARCHAR(70), `rubies` VARCHAR(70)) ENGINE=InnoDB');
        db_exec('CREATE TEMPORARY TABLE `kolhoz_collective` (`id` INT PRIMARY KEY, `money` VARCHAR(70)) ENGINE=InnoDB');
        db_exec("INSERT INTO `kolhoz_user` VALUES (3, '50000000000000000001', '0')");
        db_exec("INSERT INTO `kolhoz_collective` VALUES (4, '50000000000000000001')");
        $GLOBALS['ku']=['id' => 3, 'money' => '50000000000000000001', 'rubies' => '0'];
        $GLOBALS['mc']=['id' => 4, 'money' => '50000000000000000001'];
    }

    protected function tearDown(): void
    {
        db_exec('DROP TEMPORARY TABLE `kolhoz_collective`, `kolhoz_user`');
        unset($GLOBALS['ku'], $GLOBALS['mc']);
    }

    public function testLargeStringAmountsAreExactForVarcharAndDecimalColumns(): void
    {
        foreach (['varchar', 'decimal'] as $storage) {
            if ($storage === 'decimal') {
                db_exec('ALTER TABLE `kolhoz_user` MODIFY `money` DECIMAL(65,0), MODIFY `rubies` DECIMAL(65,0)');
                db_exec('ALTER TABLE `kolhoz_collective` MODIFY `money` DECIMAL(65,0)');
            }
            db_exec('UPDATE `kolhoz_user` SET `money` = ?, `rubies` = 0 WHERE `id` = 3', ['50000000000000000001']);
            db_exec('UPDATE `kolhoz_collective` SET `money` = ? WHERE `id` = 4', ['50000000000000000001']);
            $this->assertTrue(wallet_spend(3, 'money', '50000000000000000000'));
            $this->assertFalse(wallet_spend(3, 'money', '50000000000000000000'));
            $this->assertSame('1', (string)db_val('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3'));
            wallet_add(3, 'rubies', '1234567890123456789012345678901234567890');
            $this->assertSame('1234567890123456789012345678901234567890', (string)db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id` = 3'));
            $this->assertTrue(ct_wallet_spend(4, 'money', '50000000000000000000'));
            $this->assertFalse(ct_wallet_spend(4, 'money', '50000000000000000000'));
            ct_wallet_add(4, 'money', '1234567890123456789012345678901234567890');
            $this->assertSame('1234567890123456789012345678901234567891', (string)db_val('SELECT `money` FROM `kolhoz_collective` WHERE `id` = 4'));
        }
    }

    public function testRejectsNonCanonicalOrOutOfRangeAmounts(): void
    {
        foreach (['0', '-1', '01', '+1', '1.0', '1e3', ' 1', '', str_repeat('9', 66), 1.5] as $bad) {
            try { wallet_add(3, 'money', $bad); $this->fail('Сумма должна быть отклонена'); }
            catch (\InvalidArgumentException $e) { $this->addToAssertionCount(1); }
        }
    }

    public function testFullSixtyFiveDigitRangeIsExact(): void
    {
        $max=str_repeat('9', 65);
        db_exec('UPDATE `kolhoz_user` SET `money` = ? WHERE `id` = 3', [$max]);
        $this->assertTrue(wallet_spend(3, 'money', $max));
        $this->assertSame('0', (string)db_val('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3'));
        wallet_add(3, 'money', $max);
        $this->assertSame($max, (string)db_val('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3'));
    }

    public function testLegacyEmptyAndExponentValuesRemainSupported(): void
    {
        db_exec("UPDATE `kolhoz_user` SET `money` = '' WHERE `id` = 3");
        wallet_add(3, 'money', 7);
        $this->assertSame('7', (string)db_val('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3'));
        db_exec("UPDATE `kolhoz_user` SET `money` = '1.0E+15' WHERE `id` = 3");
        wallet_add(3, 'money', 7);
        $this->assertSame('1000000000000007', (string)db_val('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3'));
    }

    public function testOverflowAndSqlFailureRollBackTheWholeTransaction(): void
    {
        $nearMax=str_repeat('9', 63).'89';
        foreach (['varchar', 'decimal'] as $storage) {
            if ($storage === 'decimal') db_exec('ALTER TABLE `kolhoz_user` MODIFY `money` DECIMAL(65,0)');
            db_exec('UPDATE `kolhoz_user` SET `money` = ? WHERE `id` = 3', [$nearMax]);
            try {
                db_tx(function () { db_exec('UPDATE `kolhoz_user` SET `rubies` = 7 WHERE `id` = 3'); wallet_add(3, 'money', 100); });
                $this->fail('Переполнение должно вызвать ошибку');
            } catch (\RuntimeException $e) { $this->addToAssertionCount(1); }
            $this->assertSame($nearMax, (string)db_val('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3'));
            $this->assertSame('0', (string)db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id` = 3'));
        }
        db_exec('UPDATE `kolhoz_collective` SET `money` = 0 WHERE `id` = 4');
        db_exec('ALTER TABLE `kolhoz_collective` MODIFY `money` BIGINT');
        db_exec('UPDATE `kolhoz_collective` SET `money` = 9223372036854775800 WHERE `id` = 4');
        try { ct_wallet_add(4, 'money', 100); $this->fail('Переполнение BIGINT должно вызвать ошибку'); }
        catch (\RuntimeException $e) { $this->addToAssertionCount(1); }
        $this->assertSame('9223372036854775800', (string)db_val('SELECT `money` FROM `kolhoz_collective` WHERE `id` = 4'));
        try { wallet_add(999, 'money', 1); $this->fail('Отсутствующая запись должна вызвать ошибку'); }
        catch (\RuntimeException $e) { $this->addToAssertionCount(1); }
    }

    public function testSqlErrorsAndBothExistingBigintColumnsRollBack(): void
    {
        db_exec('UPDATE `kolhoz_user` SET `money` = 0 WHERE `id` = 3');
        db_exec('UPDATE `kolhoz_collective` SET `money` = 0 WHERE `id` = 4');
        db_exec('ALTER TABLE `kolhoz_user` MODIFY `money` BIGINT');
        db_exec('ALTER TABLE `kolhoz_collective` MODIFY `money` BIGINT');
        foreach (['kolhoz_user' => 3, 'kolhoz_collective' => 4] as $table => $id) {
            db_exec("UPDATE `$table` SET `money` = 9223372036854775800 WHERE `id` = ?", [$id]);
            $thrown=false;
            try {
                if ($id === 3) wallet_add($id, 'money', 100);
                else ct_wallet_add($id, 'money', 100);
            } catch (\RuntimeException $e) { $thrown=true; }
            $this->assertTrue($thrown);
            $this->assertSame('9223372036854775800', (string)db_val("SELECT `money` FROM `$table` WHERE `id` = ?", [$id]));
        }
        db_exec('ALTER TABLE `kolhoz_user` DROP `rubies`');
        $thrown=false;
        try { wallet_add(3, 'rubies', 1); } catch (\RuntimeException $e) { $thrown=true; }
        $this->assertTrue($thrown);
    }

    public function testSpendNeverTruncatesExistingOversizedBalance(): void
    {
        $oversized='1'.str_repeat('0', 65);
        foreach (['kolhoz_user' => 3, 'kolhoz_collective' => 4] as $table => $id) {
            db_exec("UPDATE `$table` SET `money` = ? WHERE `id` = ?", [$oversized, $id]);
            $thrown=false;
            try {
                if ($id === 3) wallet_spend($id, 'money', 1);
                else ct_wallet_spend($id, 'money', 1);
            } catch (\RuntimeException $e) { $thrown=true; }
            $this->assertTrue($thrown);
            $this->assertSame($oversized, (string)db_val("SELECT `money` FROM `$table` WHERE `id` = ?", [$id]));
        }
    }
    public function testFractionalDecimalColumnPreservesValues(): void
    {
        db_exec('ALTER TABLE `kolhoz_user` MODIFY `money` DECIMAL(65,6)');
        db_exec("UPDATE `kolhoz_user` SET `money` = '1500.125' WHERE `id`=3");
        $this->assertTrue(wallet_spend(3, 'money', 1000));
        wallet_add(3, 'money', 2);
        $this->assertSame('502.125000', (string)db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'));
    }

    public function testWholeOperationsKeepFractionalBalancesExact(): void
    {
        foreach (['kolhoz_user' => 3, 'kolhoz_collective' => 4] as $table => $id) {
            db_exec("UPDATE `$table` SET `money` = '1500.5' WHERE `id` = ?", [$id]);
            if ($id === 3) { $this->assertTrue(wallet_spend($id, 'money', 1000)); wallet_add($id, 'money', 2); }
            else { $this->assertTrue(ct_wallet_spend($id, 'money', 1000)); ct_wallet_add($id, 'money', 2); }
            $this->assertSame('502.5', (string)db_val("SELECT `money` FROM `$table` WHERE `id` = ?", [$id]));
        }
        db_exec("UPDATE `kolhoz_user` SET `money` = '0.9' WHERE `id` = 3");
        $this->assertFalse(wallet_spend(3, 'money', 1));
        $this->assertSame('0.9', (string)db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'));
        db_exec("UPDATE `kolhoz_user` SET `money` = '1.2e-1' WHERE `id` = 3");
        wallet_add(3, 'money', 1);
        $this->assertSame('1.12', (string)db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'));
        $nearLimit = str_repeat('9', 59) . '.5';
        db_exec('UPDATE `kolhoz_user` SET `money` = ? WHERE `id`=3', [$nearLimit]);
        try { wallet_add(3, 'money', 1); $this->fail('Переполнение дробного баланса должно вызвать ошибку'); }
        catch (\RuntimeException $e) { $this->addToAssertionCount(1); }
        $this->assertSame($nearLimit, (string)db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'));
        db_exec("UPDATE `kolhoz_user` SET `money` = '1.2345678' WHERE `id` = 3");
        try { wallet_spend(3, 'money', 1); $this->fail('Потеря точности должна вызвать ошибку'); }
        catch (\RuntimeException $e) { $this->addToAssertionCount(1); }
        $this->assertSame('1.2345678', (string)db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'));
    }

}
