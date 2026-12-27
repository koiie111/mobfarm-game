<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../inc/db.php';
require_once __DIR__ . '/../../inc/lib/admin_audit.php';

final class AdminAuditPrecisionTest extends TestCase
{
    protected function setUp(): void
    {
        HttpTestCase::resetDb();
        $this->assertNotFalse(db_connect(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME));
        // Эти сценарии проверяют legacy VARCHAR и старую ширину журнала;
        // отдельный тест ниже проверяет действующие DECIMAL и VARCHAR(80).
        db_exec("ALTER TABLE kolhoz_user MODIFY money VARCHAR(70) NULL DEFAULT '0'");
        db_exec('UPDATE kolhoz_collective SET money=0');
        db_exec('ALTER TABLE kolhoz_collective MODIFY money BIGINT NULL DEFAULT 0');
        db_exec("ALTER TABLE admin_mod_log MODIFY one_value VARCHAR(40) NOT NULL DEFAULT '0', MODIFY two_value VARCHAR(40) NOT NULL DEFAULT '0'");
    }

    protected function tearDown(): void
    {
        HttpTestCase::resetDb();
    }

    private function assertSqlFailure(callable $write): void
    {
        $error = null;
        try { $write(); } catch (RuntimeException $e) { $error = $e; }
        $this->assertInstanceOf(RuntimeException::class, $error);
    }

    public function testLargeAddAndSetKeepExactValuesAndAudit(): void
    {
        db_exec('UPDATE kolhoz_user SET money = ? WHERE id = 2', ['9223372036854775808']);
        $this->assertTrue(admin_resource_change(1, 'user', 2, 'money', '10', true));
        $this->assertSame('9223372036854775818', (string)db_val('SELECT money FROM kolhoz_user WHERE id = 2'));
        $log=db_row("SELECT one_value,two_value FROM admin_mod_log WHERE id_komu = 2 AND type = 'money_log' ORDER BY id DESC LIMIT 1");
        $this->assertSame('9223372036854775808', $log['one_value']);
        $this->assertSame('9223372036854775818', $log['two_value']);
        $this->assertTrue(admin_resource_change(1, 'user', 2, 'money', '123456789012345678901234567890'));
        $this->assertSame('123456789012345678901234567890', (string)db_val('SELECT money FROM kolhoz_user WHERE id = 2'));
    }

    public function testFractionalInputIsRejectedAndFractionalBalanceIsPreserved(): void
    {
        db_exec('UPDATE kolhoz_user SET money = ? WHERE id = 2', ['7.5']);
        $this->assertFalse(admin_resource_change(1, 'user', 2, 'money', '1.5', true));
        $this->assertFalse(admin_resource_change(1, 'user', 2, 'money', 1.5, true));
        $this->assertSame('7.5', (string)db_val('SELECT money FROM kolhoz_user WHERE id = 2'));
        $this->assertTrue(admin_resource_change(1, 'user', 2, 'money', '1', true));
        $this->assertSame('8.5', (string)db_val('SELECT money FROM kolhoz_user WHERE id = 2'));
    }

    public function testOversizedJournalAndSqlOverflowRollback(): void
    {
        $long=str_repeat('9', 41);
        db_exec('UPDATE kolhoz_user SET money = ? WHERE id = 2', [$long]);
        $this->assertFalse(admin_resource_change(1, 'user', 2, 'money', '1', true));
        $this->assertSame($long, (string)db_val('SELECT money FROM kolhoz_user WHERE id = 2'));
        db_exec('UPDATE kolhoz_collective SET money = ? WHERE id = 1', ['9223372036854775807']);
        $this->assertSqlFailure(static fn() => admin_resource_change(1, 'collective', 1, 'money', '1', true));
        $this->assertSame('9223372036854775807', (string)db_val('SELECT money FROM kolhoz_collective WHERE id = 1'));
        $this->assertSame(0, (int)db_val('SELECT COUNT(*) FROM admin_mod_log'));
    }
    public function testScientificNotationAndExcessPrecisionAreSafe(): void
    {
        db_exec('UPDATE kolhoz_user SET money = ? WHERE id = 2', ['1.2e3']);
        $this->assertTrue(admin_resource_change(1, 'user', 2, 'money', '1', true));
        $this->assertSame('1201', (string)db_val('SELECT money FROM kolhoz_user WHERE id = 2'));
        $fraction30='0.123456789012345678901234567891';
        db_exec('UPDATE kolhoz_user SET money = ? WHERE id = 2', [$fraction30]);
        $this->assertTrue(admin_resource_change(1, 'user', 2, 'money', '1', true));
        $this->assertSame('1.123456789012345678901234567891', (string)db_val('SELECT money FROM kolhoz_user WHERE id = 2'));
        $fraction='0.1234567890123456789012345678901';
        db_exec('UPDATE kolhoz_user SET money = ? WHERE id = 2', [$fraction]);
        $this->assertFalse(admin_resource_change(1, 'user', 2, 'money', '1', true));
        $this->assertSame($fraction, (string)db_val('SELECT money FROM kolhoz_user WHERE id = 2'));
    }

    public function testAfterValueAndAuditColumnOverflowRollback(): void
    {
        $before=str_repeat('9', 40);
        db_exec('UPDATE kolhoz_user SET money = ? WHERE id = 2', [$before]);
        $this->assertFalse(admin_resource_change(1, 'user', 2, 'money', '1', true));
        $this->assertSame($before, (string)db_val('SELECT money FROM kolhoz_user WHERE id = 2'));
        $this->assertSame(0, (int)db_val('SELECT COUNT(*) FROM admin_mod_log'));
        db_exec('UPDATE kolhoz_user SET money = ? WHERE id = 2', ['5']);
        $this->assertSame(0, db_exec('ALTER TABLE admin_mod_log MODIFY two_value VARCHAR(1) NOT NULL'));
        try {
            $this->assertFalse(admin_resource_change(1, 'user', 2, 'money', '100'));
            $this->assertSame('5', (string)db_val('SELECT money FROM kolhoz_user WHERE id = 2'));
            $this->assertSame(0, (int)db_val('SELECT COUNT(*) FROM admin_mod_log'));
        } finally {
            db_exec("ALTER TABLE admin_mod_log MODIFY two_value VARCHAR(40) NOT NULL DEFAULT '0'");
        }
    }

    public function testBulkGrantRollsBackAllOnUnloggableBalance(): void
    {
        db_exec('UPDATE kolhoz_user SET money = ? WHERE id = 2', ['10']);
        db_exec('UPDATE kolhoz_user SET money = ? WHERE id = 3', [str_repeat('9', 41)]);
        $this->assertFalse(admin_resource_change(1, 'user', 0, 'money', '1', true));
        $this->assertSame('10', (string)db_val('SELECT money FROM kolhoz_user WHERE id = 2'));
        $this->assertSame(0, (int)db_val('SELECT COUNT(*) FROM admin_mod_log'));
    }

    public function testExpandedJournalSupportsFullDecimalColumns(): void
    {
        db_exec("ALTER TABLE admin_mod_log MODIFY one_value VARCHAR(80) NOT NULL DEFAULT '0', MODIFY two_value VARCHAR(80) NOT NULL DEFAULT '0'");
        db_exec('ALTER TABLE kolhoz_user MODIFY money DECIMAL(65,6) NULL DEFAULT 0');
        db_exec('ALTER TABLE kolhoz_collective MODIFY money DECIMAL(65,0) NULL DEFAULT 0');
        try {
            $before=str_repeat('9', 58).'.123456';
            $after='1'.str_repeat('0', 58).'.123456';
            db_exec('UPDATE kolhoz_user SET money = ? WHERE id = 2', [$before]);
            $this->assertTrue(admin_resource_change(1, 'user', 2, 'money', '1', true));
            $this->assertSame($after, (string)db_val('SELECT money FROM kolhoz_user WHERE id = 2'));
            $log=db_row("SELECT one_value,two_value FROM admin_mod_log WHERE id_komu=2 AND type='money_log' ORDER BY id DESC LIMIT 1");
            $this->assertSame($before, $log['one_value']);
            $this->assertSame($after, $log['two_value']);
            $before=str_repeat('9', 64);
            $after='1'.str_repeat('0', 64);
            db_exec('UPDATE kolhoz_collective SET money = ? WHERE id = 1', [$before]);
            $this->assertTrue(admin_resource_change(1, 'collective', 1, 'money', '1', true));
            $this->assertSame($after, (string)db_val('SELECT money FROM kolhoz_collective WHERE id = 1'));
            $log=db_row("SELECT one_value,two_value FROM admin_mod_log WHERE id_komu=1 AND type='c_money_log' ORDER BY id DESC LIMIT 1");
            $this->assertSame($before, $log['one_value']);
            $this->assertSame($after, $log['two_value']);
            $set=str_repeat('8', 65);
            $this->assertTrue(admin_resource_change(1, 'collective', 1, 'money', $set));
            $this->assertSame($set, (string)db_val('SELECT money FROM kolhoz_collective WHERE id = 1'));
            $setLog=db_row("SELECT one_value,two_value FROM admin_mod_log WHERE id_komu=1 AND type='c_money_log' ORDER BY id DESC LIMIT 1");
            $this->assertSame($after, $setLog['one_value']);
            $this->assertSame($set, $setLog['two_value']);
            $this->assertSqlFailure(static fn() => admin_resource_change(1, 'collective', 1, 'money', str_repeat('9', 65), true));
            $this->assertSame($set, (string)db_val('SELECT money FROM kolhoz_collective WHERE id = 1'));
        } finally {
            db_exec("ALTER TABLE kolhoz_user MODIFY money VARCHAR(70) NULL DEFAULT '0'");
            db_exec('UPDATE kolhoz_collective SET money = 0');
            db_exec('ALTER TABLE kolhoz_collective MODIFY money BIGINT NULL DEFAULT 0');
            db_exec("DELETE FROM admin_mod_log");
            db_exec("ALTER TABLE admin_mod_log MODIFY one_value VARCHAR(40) NOT NULL DEFAULT '0', MODIFY two_value VARCHAR(40) NOT NULL DEFAULT '0'");
        }
    }

}
