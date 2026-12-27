<?php

use PHPUnit\Framework\TestCase;

final class ExactAmountsMigrationTest extends TestCase
{
    private ?mysqli $db = null;
    private ?int $previousReportMode = null;
    private string $schema;
    private bool $schemaCreated = false;

    protected function setUp(): void
    {
        if (getenv("MIGRATION_NUMERIC_TEST_ISOLATED") !== "1") {
            self::markTestSkipped("Нужен отдельный анонимный сервер и MIGRATION_NUMERIC_TEST_ISOLATED=1.");
        }
        $this->previousReportMode = (new mysqli_driver())->report_mode;
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $this->schema = 'kolhoz_test_numeric_' . bin2hex(random_bytes(4));
        try {
            $this->db->query("CREATE DATABASE `{$this->schema}`");
            $this->schemaCreated = true;
        } catch (mysqli_sql_exception $e) {
            if (in_array($e->getCode(), [1044, 1045, 1142], true)) {
                self::markTestSkipped("Нужно право CREATE/DROP на отдельную тестовую схему kolhoz_test_numeric_*.");
            }
            throw $e;
        }
        $this->db->select_db($this->schema);
        $this->db->query("CREATE TABLE kolhoz_user (id INT PRIMARY KEY, money VARCHAR(70), rubies VARCHAR(70), rating VARCHAR(32), euro BIGINT, zkl INT, almaz BIGINT, pod VARCHAR(10) NOT NULL, podarok VARCHAR(10) NOT NULL, timepodarok VARCHAR(10) NOT NULL)");
        foreach (['arena1','arena2','arena3','arena4','arena5','arena_win','arena2max', 'puly','pulym','cherv','drot','house','board','brick','nail','voilok','lab_m','lab_o','lab_t'] as $field) {
            $this->db->query("ALTER TABLE kolhoz_user ADD `$field` VARCHAR(32) NOT NULL DEFAULT ''");
        }
        foreach (['gardener','trofim','workman','garden_time','trofim_time','workman_time'] as $field) {
            $this->db->query("ALTER TABLE kolhoz_user ADD `$field` VARCHAR(32) NOT NULL DEFAULT ''");
        }
        $this->db->query("ALTER TABLE kolhoz_user ADD arena2time VARCHAR(32) NOT NULL DEFAULT ''");
        $this->db->query("CREATE TABLE jurnal (id INT PRIMARY KEY, time TEXT NULL, gde_id TEXT NULL)");
        $this->db->query("INSERT INTO jurnal VALUES (1, '9', NULL), (2, '10', '2'), (3, '', '')");
        $this->db->query("CREATE TABLE kolhoz_tikets (id INT PRIMARY KEY,id_user TEXT NOT NULL,id_who TEXT NOT NULL,`read` TEXT NOT NULL)");
        $this->db->query("CREATE TABLE kolhoz_jalob (id INT PRIMARY KEY,id_user TEXT NOT NULL,id_jalob TEXT NOT NULL,id_who TEXT NOT NULL,`read` TEXT NOT NULL)");
        $this->db->query("INSERT INTO kolhoz_tikets VALUES (1,'3','','0')");
        $this->db->query("INSERT INTO kolhoz_jalob VALUES (1,'3','4','','0')");
        $this->db->query("CREATE TABLE kolhoz_level (id INT PRIMARY KEY, level VARCHAR(4) NULL DEFAULT '0', rating VARCHAR(64) NULL DEFAULT '0', UNIQUE KEY (level))");
        $this->db->query("INSERT INTO kolhoz_level VALUES (1,'2','9223372036854775807'),(2,NULL,NULL)");
        $this->db->query("CREATE TABLE kolhoz_tree (id INT PRIMARY KEY,rating TEXT NULL)");
        $this->db->query("CREATE TABLE kolhoz_pet (id INT PRIMARY KEY,rating TEXT NULL)");
        $this->db->query("INSERT INTO kolhoz_tree VALUES (1,'123456789012345678901234567890'),(2,NULL)");
        $this->db->query("INSERT INTO kolhoz_pet VALUES (1,'')");
        $this->db->query("CREATE TABLE kolhoz_collective (id INT PRIMARY KEY, money BIGINT, rubies BIGINT, rating BIGINT)");
        $this->db->query("CREATE TABLE kolhoz_collective_user (id INT PRIMARY KEY, money BIGINT, rubies BIGINT, rating BIGINT, rating_week BIGINT)");
        $this->db->query("CREATE TABLE admin_mod_log (id INT PRIMARY KEY, one_value VARCHAR(40) NOT NULL DEFAULT '0', two_value VARCHAR(40) NOT NULL DEFAULT '0')");
        $this->db->query("INSERT INTO kolhoz_user (id,money,rubies,rating,euro,zkl,almaz,pod,podarok,timepodarok) VALUES (1, '12345678901234567890.123456', '-1.5E+2', '2.5', 4, 5, 6, '', '9999999999', '1234567890')");
        $this->db->query("INSERT INTO kolhoz_collective VALUES (1, 3, 4, 5)");
        $this->db->query("INSERT INTO kolhoz_collective_user VALUES (1, 3, 4, 5, 6)");
        $this->db->query("INSERT INTO admin_mod_log VALUES (1, '1.25', '2.5')");
        putenv('MIGRATION_NUMERIC_WRITES_STOPPED=1');
        putenv('MIGRATION_NUMERIC_BACKUP_VERIFIED=1');
    }

    protected function tearDown(): void
    {
        if ($this->schemaCreated) $this->db->query("DROP DATABASE `{$this->schema}`");
        $this->db?->close();
        putenv('MIGRATION_NUMERIC_WRITES_STOPPED');
        putenv('MIGRATION_NUMERIC_BACKUP_VERIFIED');
        if ($this->previousReportMode !== null) mysqli_report($this->previousReportMode);
    }

    private function migrate(): void
    {
        $migration = require __DIR__ . '/../../migrations/0015_exact_amounts.php';
        $migration($this->db);
    }

    public function testEarlierCleaningPreservesFractionsAndAudit(): void
    {
        $migration = require __DIR__ . "/../../migrations/0006_data_cleaning.php";
        $migration($this->db);
        $row = $this->db->query("SELECT money, rubies, rating FROM kolhoz_user")->fetch_assoc();
        self::assertSame("12345678901234567890.123456", $row["money"]);
        self::assertSame("-1.5E+2", $row["rubies"]);
        self::assertSame("2.5", $row["rating"]);
        self::assertSame("1.25", $this->db->query("SELECT one_value FROM admin_mod_log")->fetch_row()[0]);
    }

    public function testExactConversionAndIdempotence(): void
    {
        $this->migrate();
        $this->migrate();
        $row = $this->db->query('SELECT * FROM kolhoz_user')->fetch_assoc();
        self::assertSame('12345678901234567890.123456', $row['money']);
        self::assertSame('-150.000000', $row['rubies']);
        self::assertSame('2.500000', $row['rating']);
        self::assertSame('6', $row['almaz']);
        self::assertSame('1.25', $this->db->query('SELECT one_value FROM admin_mod_log')->fetch_row()[0]);
        self::assertSame('80', $this->db->query("SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='admin_mod_log' AND COLUMN_NAME='one_value'")->fetch_row()[0]);
        self::assertSame('decimal(65,0)', $this->db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_collective_user' AND COLUMN_NAME='rating_week'")->fetch_row()[0]);
    }

    public function testPrecisionFailureOccursBeforeAnyChanges(): void
    {
        $this->db->query("UPDATE kolhoz_user SET rating='1.0000001'");
        try { $this->migrate(); self::fail('Expected preflight failure'); }
        catch (RuntimeException $e) { self::assertStringContainsString('изменения не выполнены', $e->getMessage()); }
        self::assertSame('-1.5E+2', $this->db->query('SELECT rubies FROM kolhoz_user')->fetch_row()[0]);
        self::assertSame('varchar(70)', $this->db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='money'")->fetch_row()[0]);
    }

    public function testCatalogExperiencePreservesLargeValuesAndNull(): void
    {
        $migration = require __DIR__ . '/../../migrations/0024_catalog_experience.php';
        $migration($this->db);
        $migration($this->db);
        self::assertSame('123456789012345678901234567890', $this->db->query('SELECT rating FROM kolhoz_tree WHERE id=1')->fetch_row()[0]);
        self::assertNull($this->db->query('SELECT rating FROM kolhoz_tree WHERE id=2')->fetch_row()[0]);
        self::assertSame('0', $this->db->query('SELECT rating FROM kolhoz_pet WHERE id=1')->fetch_row()[0]);
    }

    public function testCatalogFractionIsNotRoundedByCleaningOrMigration(): void
    {
        $this->db->query("UPDATE kolhoz_tree SET rating='2.5' WHERE id=1");
        $clean = require __DIR__ . '/../../migrations/0006_data_cleaning.php';
        $clean($this->db);
        $migration = require __DIR__ . '/../../migrations/0024_catalog_experience.php';
        try { $migration($this->db); self::fail('Expected preflight failure'); }
        catch (RuntimeException $e) { self::assertStringContainsString('изменения не выполнены', $e->getMessage()); }
        self::assertSame('2.5', $this->db->query('SELECT rating FROM kolhoz_tree WHERE id=1')->fetch_row()[0]);
        self::assertSame('text', $this->db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_pet' AND COLUMN_NAME='rating'")->fetch_row()[0]);
    }

    public function testLevelThresholdsKeepLargeValuesAndNull(): void
    {
        $migration = require __DIR__ . '/../../migrations/0023_level_thresholds.php';
        $migration($this->db);
        $migration($this->db);
        self::assertSame('9223372036854775807', $this->db->query('SELECT rating FROM kolhoz_level WHERE id=1')->fetch_row()[0]);
        self::assertNull($this->db->query('SELECT rating FROM kolhoz_level WHERE id=2')->fetch_row()[0]);
    }

    public function testLevelCollisionStopsBeforeAnyChange(): void
    {
        $this->db->query("INSERT INTO kolhoz_level VALUES (3,'02','100')");
        $migration = require __DIR__ . '/../../migrations/0023_level_thresholds.php';
        try { $migration($this->db); self::fail('Expected preflight failure'); }
        catch (RuntimeException $e) { self::assertStringContainsString('дублирующийся номер уровня', $e->getMessage()); }
        self::assertSame('varchar(64)', $this->db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_level' AND COLUMN_NAME='rating'")->fetch_row()[0]);
    }

    public function testSupportIdsAndOmittedResponderArePreserved(): void
    {
        $migration = require __DIR__ . '/../../migrations/0022_support_ids.php';
        $migration($this->db);
        $migration($this->db);
        self::assertSame(['id_user'=>'3','id_who'=>'0','read'=>'0'], $this->db->query('SELECT id_user,id_who,`read` FROM kolhoz_tikets')->fetch_assoc());
        $this->db->query("INSERT INTO kolhoz_jalob (id,id_user,id_jalob,`read`) VALUES (2,3,4,0)");
        self::assertSame('0', $this->db->query('SELECT id_who FROM kolhoz_jalob WHERE id=2')->fetch_row()[0]);
    }

    public function testInvalidComplaintIdStopsAllChanges(): void
    {
        $this->db->query("UPDATE kolhoz_jalob SET id_who='2147483648'");
        $migration = require __DIR__ . '/../../migrations/0022_support_ids.php';
        try { $migration($this->db); self::fail('Expected preflight failure'); }
        catch (RuntimeException $e) { self::assertStringContainsString('изменения не выполнены', $e->getMessage()); }
        self::assertSame('', $this->db->query('SELECT id_who FROM kolhoz_tikets')->fetch_row()[0]);
        self::assertSame('text', $this->db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_tikets' AND COLUMN_NAME='id_user'")->fetch_row()[0]);
    }

    public function testHelperCountersAndTimesAreConvertedExactly(): void
    {
        $this->db->query("UPDATE kolhoz_user SET gardener='2', garden_time='4294967295', trofim='1'");
        $migration = require __DIR__ . '/../../migrations/0020_helper_counters.php';
        $migration($this->db);
        $migration($this->db);
        $row = $this->db->query('SELECT gardener,garden_time,trofim,trofim_time FROM kolhoz_user')->fetch_assoc();
        self::assertSame(['gardener'=>'2','garden_time'=>'4294967295','trofim'=>'1','trofim_time'=>'0'], $row);
    }

    public function testHelperTimeOverflowFailsBeforeAlter(): void
    {
        $this->db->query("UPDATE kolhoz_user SET trofim_time='4294967296', gardener=''");
        $migration = require __DIR__ . '/../../migrations/0020_helper_counters.php';
        try { $migration($this->db); self::fail('Expected preflight failure'); }
        catch (RuntimeException $e) { self::assertStringContainsString('изменения не выполнены', $e->getMessage()); }
        self::assertSame('', $this->db->query('SELECT gardener FROM kolhoz_user')->fetch_row()[0]);
        self::assertSame('varchar(32)', $this->db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='gardener'")->fetch_row()[0]);
    }

    public function testTimestampsKeepNullAndSortNumerically(): void
    {
        $migration = require __DIR__ . '/../../migrations/0018_numeric_timestamps.php';
        $migration($this->db);
        $migration($this->db);
        self::assertSame(['10', '9', '0'], array_column($this->db->query('SELECT time FROM jurnal ORDER BY time DESC')->fetch_all(MYSQLI_ASSOC), 'time'));
        self::assertNull($this->db->query('SELECT gde_id FROM jurnal WHERE id=1')->fetch_row()[0]);
        self::assertSame('0', $this->db->query('SELECT arena2time FROM kolhoz_user')->fetch_row()[0]);
    }

    public function testTimestampOverflowFailsBeforeNormalization(): void
    {
        $this->db->query("UPDATE jurnal SET time='4294967296' WHERE id=1");
        $clean = require __DIR__ . '/../../migrations/0006_data_cleaning.php';
        $clean($this->db);
        $migration = require __DIR__ . '/../../migrations/0018_numeric_timestamps.php';
        try { $migration($this->db); self::fail('Expected preflight failure'); }
        catch (RuntimeException $e) { self::assertStringContainsString('изменения не выполнены', $e->getMessage()); }
        self::assertSame('', $this->db->query('SELECT arena2time FROM kolhoz_user')->fetch_row()[0]);
        self::assertSame('text', $this->db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='jurnal' AND COLUMN_NAME='time'")->fetch_row()[0]);
    }

    public function testIntegerResourcesPreserveRangeAndAreIdempotent(): void
    {
        $this->db->query("UPDATE kolhoz_user SET puly='12345678901234567890123456789012', arena1='', nail='-5'");
        $clean = require __DIR__ . '/../../migrations/0006_data_cleaning.php';
        $clean($this->db);
        $migration = require __DIR__ . '/../../migrations/0017_integer_resources.php';
        $migration($this->db);
        $migration($this->db);
        $row = $this->db->query('SELECT puly,arena1,nail FROM kolhoz_user')->fetch_assoc();
        self::assertSame(['puly' => '12345678901234567890123456789012', 'arena1' => '0', 'nail' => '-5'], $row);
    }

    public function testIntegerResourcePreflightDoesNotNormalizeOtherValues(): void
    {
        $this->db->query("UPDATE kolhoz_user SET puly='1.5', arena1=''");
        $migration = require __DIR__ . '/../../migrations/0017_integer_resources.php';
        try { $migration($this->db); self::fail('Expected preflight failure'); }
        catch (RuntimeException $e) { self::assertStringContainsString('изменения не выполнены', $e->getMessage()); }
        self::assertSame('', $this->db->query('SELECT arena1 FROM kolhoz_user')->fetch_row()[0]);
        self::assertSame('varchar(32)', $this->db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='arena1'")->fetch_row()[0]);
    }

    public function testGiftCountersPreserveLargeValuesAndRepeat(): void
    {
        $migration = require __DIR__ . '/../../migrations/0016_gift_counters.php';
        $migration($this->db);
        $migration($this->db);
        $row = $this->db->query('SELECT pod,podarok,timepodarok FROM kolhoz_user')->fetch_assoc();
        self::assertSame(['pod' => '0', 'podarok' => '9999999999', 'timepodarok' => '1234567890'], $row);
    }

    public function testGiftInvalidValueFailsBeforeNormalizingOrAltering(): void
    {
        $this->db->query("UPDATE kolhoz_user SET podarok='1e2'");
        $clean = require __DIR__ . '/../../migrations/0006_data_cleaning.php';
        $clean($this->db);
        $migration = require __DIR__ . '/../../migrations/0016_gift_counters.php';
        try { $migration($this->db); self::fail('Expected preflight failure'); }
        catch (RuntimeException $e) { self::assertStringContainsString('изменения не выполнены', $e->getMessage()); }
        $row = $this->db->query('SELECT pod,podarok FROM kolhoz_user')->fetch_assoc();
        self::assertSame(['pod' => '', 'podarok' => '1e2'], $row);
        self::assertSame('varchar(10)', $this->db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='pod'")->fetch_row()[0]);
    }

    public function testBackupAndStoppedWritersAreRequired(): void
    {
        putenv("MIGRATION_NUMERIC_BACKUP_VERIFIED");
        try { $this->migrate(); self::fail("Expected backup guard"); }
        catch (RuntimeException $e) { self::assertStringContainsString("проверьте резервную копию", $e->getMessage()); }
        self::assertSame("varchar(70)", $this->db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='money'")->fetch_row()[0]);
    }

    public function testHugeExponentIsRejectedBeforeAnyAlter(): void
    {
        $this->db->query("UPDATE kolhoz_user SET rating='1e99999999'");
        try { $this->migrate(); self::fail('Expected preflight failure'); }
        catch (RuntimeException $e) { self::assertStringContainsString('изменения не выполнены', $e->getMessage()); }
        self::assertSame('varchar(70)', $this->db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='money'")->fetch_row()[0]);
    }
}
