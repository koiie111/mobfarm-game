<?php

require_once __DIR__.'/../../inc/db.php';

final class DbFailureContractTest extends \PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        self::assertNotFalse(db_connect(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME));
        db_query('CREATE TEMPORARY TABLE arch08_test (id INT PRIMARY KEY, funds INT, prize TINYINT) ENGINE=InnoDB');
        db_query('INSERT INTO arch08_test VALUES (1,100,0)');
    }

    public function testSqlFailureThrowsWithoutExposingQueryOrParameter(): void
    {
        $error=null;
        try { db_val('SELECT `private_column` FROM `arch08_test` WHERE id = ?', ['SENSITIVE_VALUE']); }
        catch (RuntimeException $e) { $error=$e; }
        self::assertInstanceOf(RuntimeException::class,$error);
        self::assertStringNotContainsString('private_column',$error->getMessage());
        self::assertStringNotContainsString('SENSITIVE_VALUE',$error->getMessage());
        self::assertFalse(db_query('SELECT `private_column` FROM `arch08_test`'));
        self::assertNull(db_row('SELECT id FROM arch08_test WHERE id=?',[999]));
        self::assertSame([],db_all('SELECT id FROM arch08_test WHERE id=?',[999]));
    }

    public function testOverflowWarningRollsBackDebitAndCallsRollbackCallback(): void
    {
        $events=[];
        $error=null;
        try {
            db_tx(function () use (&$events) {
                db_tx_on_rollback(function () use (&$events) { $events[]='rollback'; });
                db_exec('UPDATE arch08_test SET funds=funds-50 WHERE id=1');
                db_exec('UPDATE arch08_test SET prize=999 WHERE id=1');
                return true;
            });
        } catch (RuntimeException $e) { $error=$e; }
        self::assertInstanceOf(RuntimeException::class,$error);
        self::assertStringNotContainsString('999',$error->getMessage());
        self::assertSame('100',(string)db_val('SELECT funds FROM arch08_test WHERE id=1'));
        self::assertSame('0',(string)db_val('SELECT prize FROM arch08_test WHERE id=1'));
        self::assertSame(['rollback'],$events);
    }

    public function testSqlErrorInsideTransactionRollsBackEarlierDebit(): void
    {
        $error=null;
        try {
            db_tx(function () {
                db_exec('UPDATE arch08_test SET funds=funds-50 WHERE id=1');
                db_exec('UPDATE arch08_test SET private_missing=? WHERE id=1',['TOKEN_SECRET']);
                return true;
            });
        } catch (RuntimeException $e) { $error=$e; }
        self::assertInstanceOf(RuntimeException::class,$error);
        self::assertStringNotContainsString('TOKEN_SECRET',$error->getMessage());
        self::assertSame('100',(string)db_val('SELECT funds FROM arch08_test WHERE id=1'));
    }

    public function testIgnoredCheckViolationRollsBackEarlierChanges(): void
    {
        db_exec('CREATE TEMPORARY TABLE arch08_check (id INT PRIMARY KEY CHECK (id <> 3)) ENGINE=InnoDB');
        $error = null;
        try {
            db_tx(static function (): void {
                db_exec('UPDATE arch08_test SET funds=50 WHERE id=1');
                db_exec('INSERT IGNORE INTO arch08_check VALUES (3)');
            });
        } catch (RuntimeException $e) { $error = $e; }
        self::assertInstanceOf(RuntimeException::class, $error);
        self::assertSame('100', (string)db_val('SELECT funds FROM arch08_test WHERE id=1'));
        self::assertSame(0, (int)db_val('SELECT COUNT(*) FROM arch08_check'));
    }

    public function testExpectedDuplicateInsertIgnoreDoesNotFail(): void
    {
        self::assertTrue(db_tx(function () {
            self::assertSame(0,db_exec('INSERT IGNORE INTO arch08_test VALUES (1,1,1)'));
            self::assertSame(1,db_exec('UPDATE arch08_test SET funds=99 WHERE id=1'));
            return true;
        }));
        self::assertSame('99',(string)db_val('SELECT funds FROM arch08_test WHERE id=1'));
    }
}
