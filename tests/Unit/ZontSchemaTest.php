<?php

require_once __DIR__ . '/../../inc/db.php';
require_once __DIR__ . '/../../inc/functions.php';

final class ZontSchemaTest extends HttpTestCase
{
    private int $previousReportMode;

    protected function setUp(): void
    {
        self::resetDb();
        $this->previousReportMode = (new mysqli_driver())->report_mode;
        self::assertNotFalse(db_connect(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME));
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['ku']);
        mysqli_report($this->previousReportMode);
        parent::tearDown();
    }

    private function migrate(): void
    {
        $migration = require __DIR__ . '/../../migrations/0026_zont_schema.php';
        $migration($GLOBALS['db']);
    }

    public function testFreshColumnStartsAtZeroWithoutChangingOtherValues(): void
    {
        self::assertTrue(self::db()->query('ALTER TABLE kolhoz_user DROP COLUMN zont'));
        self::assertSame(0, (int)self::db()->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='zont'")->fetch_row()[0]);
        $before = (string)self::db()->query('SELECT money FROM kolhoz_user WHERE id=3')->fetch_row()[0];
        $this->migrate();
        self::assertSame('0', (string)self::db()->query('SELECT zont FROM kolhoz_user WHERE id=3')->fetch_row()[0]);
        self::assertSame(0, (int)self::db()->query('SELECT COUNT(*) FROM kolhoz_user WHERE zont<>0 OR zont IS NULL')->fetch_row()[0]);
        self::assertSame($before, (string)self::db()->query('SELECT money FROM kolhoz_user WHERE id=3')->fetch_row()[0]);
    }

    public function testCompatibleColumnAndExistingValuesArePreserved(): void
    {
        self::db()->query("UPDATE kolhoz_user SET zont=123456789012345678901234567890 WHERE id=3");
        $this->migrate();
        $this->migrate();
        self::assertSame('123456789012345678901234567890', (string)self::db()->query('SELECT zont FROM kolhoz_user WHERE id=3')->fetch_row()[0]);
    }

    public function testIncompatibleColumnFailsWithoutChangingData(): void
    {
        self::db()->query("ALTER TABLE kolhoz_user MODIFY zont VARCHAR(70) NOT NULL DEFAULT '0'");
        self::db()->query("UPDATE kolhoz_user SET zont='1.5' WHERE id=3");
        try { $this->migrate(); self::fail('Ожидался отказ при несовместимой схеме'); }
        catch (RuntimeException $e) { self::assertStringContainsString('zont', $e->getMessage()); }
        self::assertSame('1.5', self::db()->query('SELECT zont FROM kolhoz_user WHERE id=3')->fetch_row()[0]);
        self::assertSame('varchar(70)', self::db()->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='zont'")->fetch_row()[0]);
    }

    public function testWalletRejectsOverflowWithoutChangingCounter(): void
    {
        $max = str_repeat('9', 65);
        db_exec('UPDATE kolhoz_user SET zont=? WHERE id=?', [$max, 3]);
        try { wallet_add(3, 'zont', 1); self::fail('Переполнение должно быть отклонено'); }
        catch (RuntimeException $e) { self::assertStringContainsString('точно', $e->getMessage()); }
        self::assertSame($max, (string)db_val('SELECT zont FROM kolhoz_user WHERE id=?', [3]));
    }

    public function testRealWalletAddAndPlusZont(): void
    {
        $GLOBALS['ku'] = ['id'=>3, 'zont'=>'0'];
        wallet_add(3, 'zont', 1);
        plus_zont(1);
        self::assertSame('2', (string)db_val('SELECT zont FROM kolhoz_user WHERE id=?', [3]));
    }
}
