<?php
// SEC-06.01: хелперы db_run/db_row/db_all/db_val/db_exec с плейсхолдерами.
// Работают на фикстурной БД kolhoz_test; временная таблица живёт только в сессии.

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../inc/db.php';

final class DbHelpersTest extends TestCase
{
    protected function setUp(): void
    {
        $this->assertNotFalse(db_connect(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME));
        db_query('DROP TEMPORARY TABLE IF EXISTS t_helpers');
        db_query('CREATE TEMPORARY TABLE t_helpers (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(50), n INT)');
    }

    public function testExecAndRow(): void
    {
        $this->assertSame(1, db_exec('INSERT INTO t_helpers (name, n) VALUES (?, ?)', ['a', 5]));
        $row = db_row('SELECT name, n FROM t_helpers WHERE name = ?', ['a']);
        $this->assertSame('a', $row['name']);
        $this->assertEquals(5, $row['n']);
        $this->assertNull(db_row('SELECT * FROM t_helpers WHERE name = ?', ['нет']));
    }

    public function testAllAndVal(): void
    {
        db_exec('INSERT INTO t_helpers (name, n) VALUES (?, ?), (?, ?)', ['a', 1, 'b', 2]);
        $this->assertCount(2, db_all('SELECT * FROM t_helpers ORDER BY id'));
        $this->assertSame([], db_all('SELECT * FROM t_helpers WHERE n > ?', [100]));
        $this->assertEquals(3, db_val('SELECT SUM(n) FROM t_helpers'));
        $this->assertNull(db_val('SELECT n FROM t_helpers WHERE id = ?', [999]));
    }

    public function testExecCountsAffectedRows(): void
    {
        db_exec('INSERT INTO t_helpers (name, n) VALUES (?, ?), (?, ?)', ['a', 1, 'b', 1]);
        $this->assertSame(2, db_exec('UPDATE t_helpers SET n = n + ? WHERE n = ?', [1, 1]));
        $this->assertSame(0, db_exec('DELETE FROM t_helpers WHERE name = ?', ['нет']));
    }

    public function testNewHelpersThrowOnSqlErrorsAndLegacyQueryRemainsSoft(): void
    {
        foreach ([
            static fn() => db_run('SELECT * FROM no_such_table_xyz'),
            static fn() => db_row('SELECT * FROM no_such_table_xyz'),
            static fn() => db_all('SELECT * FROM no_such_table_xyz'),
            static fn() => db_val('SELECT * FROM no_such_table_xyz'),
            static fn() => db_exec('UPDATE no_such_table_xyz SET a = 1'),
        ] as $query) {
            $error = null;
            try { $query(); } catch (RuntimeException $e) { $error = $e; }
            $this->assertInstanceOf(RuntimeException::class, $error);
            $this->assertStringNotContainsString('no_such_table_xyz', $error->getMessage());
        }
        $this->assertFalse(db_query('SELECT * FROM no_such_table_xyz'));
    }

    public function testHostileValuesAreData(): void
    {
        foreach (["'", '"', '\\', '%', '1 OR 1=1', "'; DROP TABLE t_helpers; --"] as $v) {
            db_exec('INSERT INTO t_helpers (name, n) VALUES (?, 0)', [$v]);
            $this->assertSame($v, db_val('SELECT name FROM t_helpers WHERE name = ?', [$v]));
        }
        $this->assertSame(6, (int)db_val('SELECT COUNT(*) FROM t_helpers'));
        $this->assertNull(db_row('SELECT * FROM t_helpers WHERE id = ?', ['999 OR 1=1']));
    }
    public function testTxCommitsAndReturnsResult(): void
    {
        $r = db_tx(function () {
            db_exec('INSERT INTO t_helpers (name, n) VALUES (?, ?)', ['a', 1]);
            return 'ok';
        });
        $this->assertSame('ok', $r);
        $this->assertEquals(1, db_val('SELECT COUNT(*) FROM t_helpers'));
    }

    public function testTxRollsBackOnFalseAndException(): void
    {
        $this->assertFalse(db_tx(function () {
            db_exec('INSERT INTO t_helpers (name, n) VALUES (?, ?)', ['a', 1]);
            return false;
        }));
        $this->assertEquals(0, db_val('SELECT COUNT(*) FROM t_helpers'));

        try {
            db_tx(function () {
                db_exec('INSERT INTO t_helpers (name, n) VALUES (?, ?)', ['b', 2]);
                throw new RuntimeException('boom');
            });
            $this->fail('исключение должно пробрасываться');
        } catch (RuntimeException $e) {
            $this->assertSame('boom', $e->getMessage());
        }
        $this->assertEquals(0, db_val('SELECT COUNT(*) FROM t_helpers'));
    }

    public function testNestedTxRollsBackWithOuter(): void
    {
        $this->assertFalse(db_tx(function () {
            db_tx(function () {
                db_exec('INSERT INTO t_helpers (name, n) VALUES (?, ?)', ['in', 1]);
                return true;
            });
            return false;
        }));
        $this->assertEquals(0, db_val('SELECT COUNT(*) FROM t_helpers'));
        // после отката транзакции снова открываются
        $this->assertTrue(db_tx(fn () => db_exec('INSERT INTO t_helpers (name, n) VALUES (?, ?)', ['x', 1]) === 1));
        $this->assertEquals(1, db_val('SELECT COUNT(*) FROM t_helpers'));
    }

    public function testAllTablesAreInnoDb(): void
    {
        $this->assertSame([], db_all(
            "SELECT TABLE_NAME FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND ENGINE <> 'InnoDB'"
        ));
        $this->assertEquals('PRIMARY', db_val(
            "SELECT INDEX_NAME FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'kolhoz_user' AND COLUMN_NAME = 'id' AND INDEX_NAME = 'PRIMARY'"
        ));
    }
}
