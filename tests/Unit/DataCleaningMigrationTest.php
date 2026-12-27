<?php
// DB-04.02: миграция 0006 заменяет пустые строки, сохраняет научную/дробную запись,
// а нечисловой мусор оставляет как есть и пишет в лог.
// Перед каждым тестом восстанавливается анонимная тестовая база.

require_once __DIR__ . '/../../inc/db.php';

final class DataCleaningMigrationTest extends HttpTestCase
{
    private string $logPath;

    protected function setUp(): void
    {
        self::resetDb();
        $this->assertNotFalse(db_connect(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME));
        db_exec("INSERT IGNORE INTO kolhoz_fishing (id, info) VALUES (1, ''), (2, '')");
        $this->logPath = sys_get_temp_dir() . '/migration_0006_' . getmypid() . '_' . bin2hex(random_bytes(4)) . '.log';
        putenv('MIGRATION_LOG=' . $this->logPath);
    }

    protected function tearDown(): void
    {
        putenv('MIGRATION_LOG');
        @unlink($this->logPath);
        parent::tearDown();
    }

    /** Миграция управляет собственной транзакцией; фикстура обновляется перед каждым тестом. */
    private function migrateAndAssert(callable $assert): void
    {
        global $db;
        $migration = require __DIR__ . '/../../migrations/0006_data_cleaning.php';
        $mode = (string)db_val('SELECT @@SESSION.sql_mode');
        try {
            // Исторический CLI-раннер применяет 0006 в отдельной legacy-сессии.
            db_exec("SET SESSION sql_mode=''");
            $migration($db);
            $assert();
        } finally {
            $db->execute_query('SET SESSION sql_mode=?', [$mode]);
        }
    }

    public function testEmptyStringsBecomeZero(): void
    {
        db_exec("INSERT IGNORE INTO kolhoz_fishing (id, info) VALUES (1, '')");
        db_exec("UPDATE kolhoz_fishing SET info = '' WHERE id = 1");
        db_exec("UPDATE kolhoz_fishing SET info = '' WHERE id = 2");
        $this->migrateAndAssert(function () {
            $this->assertSame('0', db_val('SELECT info FROM kolhoz_fishing WHERE id = 1'));
            $this->assertSame('0', db_val('SELECT info FROM kolhoz_fishing WHERE id = 2'));
        });
    }

    public function testScientificNotationAndFractionsStayUnchanged(): void
    {
        db_exec("INSERT IGNORE INTO kolhoz_fishing (id, info) VALUES (1, '')");
        db_exec("UPDATE kolhoz_fishing SET info = '1.0E+15' WHERE id = 1");
        db_exec("UPDATE kolhoz_fishing SET info = '2.5' WHERE id = 2");
        $this->migrateAndAssert(function () {
            $this->assertSame('1.0E+15', db_val('SELECT info FROM kolhoz_fishing WHERE id = 1'));
            $this->assertSame('2.5', db_val('SELECT info FROM kolhoz_fishing WHERE id = 2'));
        });
    }

    public function testResourceFractionsAndAuditValuesArePreserved(): void
    {
        db_exec("UPDATE kolhoz_user SET money = '1.1', rubies = '2.5', rating = '1.234567E+12' WHERE id = 3");
        db_exec("INSERT INTO admin_mod_log (id_user,id_komu,type,one_value,two_value,time) VALUES (0,0,'','1.1','2.5',0)");
        $id = db_insert_id();
        $this->migrateAndAssert(function () use ($id) {
            $this->assertSame('1.100000', db_val('SELECT money FROM kolhoz_user WHERE id = 3'));
            $this->assertSame('2.500000', db_val('SELECT rubies FROM kolhoz_user WHERE id = 3'));
            $this->assertSame('1234567000000.000000', db_val('SELECT rating FROM kolhoz_user WHERE id = 3'));
            $this->assertSame(['one_value' => '1.1', 'two_value' => '2.5'], db_row('SELECT one_value,two_value FROM admin_mod_log WHERE id = ?', [$id]));
        });
    }

    public function testAlreadyIntegerValuesAreNotTouched(): void
    {
        db_exec("UPDATE kolhoz_fishing SET info = '-425636268' WHERE id = 2");
        $this->migrateAndAssert(function () {
            $this->assertSame('-425636268', db_val('SELECT info FROM kolhoz_fishing WHERE id = 2'));
        });
    }

    public function testGarbageIsLoggedAndKept(): void
    {
        db_exec("UPDATE kolhoz_fishing SET info = 'нет данных' WHERE id = 2");

        $this->migrateAndAssert(function () {
            $this->assertSame('нет данных', db_val('SELECT info FROM kolhoz_fishing WHERE id = 2'));
            $log = (string)file_get_contents($this->logPath);
            $this->assertStringContainsString('kolhoz_fishing.info id=2', $log);
            $this->assertStringContainsString('нет данных', $log);
        });
    }

    public function testSecondRunChangesNothing(): void
    {
        db_exec("UPDATE kolhoz_fishing SET info = '1.5E+2' WHERE id = 2");
        $this->migrateAndAssert(function () {
            global $db;
            $before = db_val('SELECT info FROM kolhoz_fishing WHERE id = 2');
            $migration = require __DIR__ . '/../../migrations/0006_data_cleaning.php';
            $migration($db);
            $this->assertSame($before, db_val('SELECT info FROM kolhoz_fishing WHERE id = 2'));
        });
    }
}
