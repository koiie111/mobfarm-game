<?php

use PHPUnit\Framework\TestCase;

final class LegacyCharsetMigrationTest extends TestCase
{
    private mysqli $db;
    private int $previousReportMode;

    protected function setUp(): void
    {
        $this->previousReportMode = (new mysqli_driver())->report_mode;
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $this->db->set_charset('utf8mb4');
        putenv('MIGRATION_CHARSET_BACKUP_VERIFIED=1');
        putenv('MIGRATION_CHARSET_ENCODING_MAP');
    }

    protected function tearDown(): void
    {
        $this->db->query('DROP TABLE IF EXISTS db03_a_legacy, db03_z_legacy');
        $this->db->close();
        putenv('MIGRATION_CHARSET_BACKUP_VERIFIED');
        putenv('MIGRATION_CHARSET_ENCODING_MAP');
        mysqli_report($this->previousReportMode);
    }

    private function migrate(): void
    {
        $migration = require __DIR__ . '/../../migrations/0008_legacy_charsets.php';
        $migration($this->db);
    }

    public function testNonAsciiRequiresExplicitChoiceBeforeChangingTables(): void
    {
        $this->db->query('CREATE TABLE db03_a_legacy (v VARCHAR(30)) CHARACTER SET cp1251');
        $this->db->query('CREATE TABLE db03_z_legacy (v VARCHAR(30)) CHARACTER SET cp1251');
        $this->db->query('INSERT INTO db03_z_legacy VALUES (CONVERT(0xCFF0E8E2E5F2 USING cp1251))');
        $before = $this->db->query('SHOW CREATE TABLE db03_a_legacy')->fetch_row()[1];
        try {
            $this->migrate();
            self::fail('Требуется явное решение для не-ASCII.');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('db03_z_legacy.v', $e->getMessage());
        }
        self::assertSame($before, $this->db->query('SHOW CREATE TABLE db03_a_legacy')->fetch_row()[1]);
    }

    public function testStandardConversionPreservesCorrectCp1251(): void
    {
        $this->db->query('CREATE TABLE db03_a_legacy (v VARCHAR(300) NOT NULL DEFAULT \'\') CHARACTER SET cp1251');
        $this->db->query('INSERT INTO db03_a_legacy VALUES (CONVERT(0xCFF0E8E2E5F2 USING cp1251))');
        putenv('MIGRATION_CHARSET_ENCODING_MAP={"db03_a_legacy.v":"standard"}');
        $this->migrate();
        self::assertSame('Привет', $this->db->query('SELECT v FROM db03_a_legacy')->fetch_row()[0]);
        $this->db->query('INSERT INTO db03_a_legacy VALUES ()');
        self::assertSame('', $this->db->query('SELECT v FROM db03_a_legacy WHERE v = \'\'')->fetch_row()[0]);
    }

    public function testLargeCp1251TextIsNotTruncated(): void
    {
        $this->db->query('CREATE TABLE db03_a_legacy (v TEXT NOT NULL) CHARACTER SET cp1251');
        $this->db->query('INSERT INTO db03_a_legacy VALUES (REPEAT(CONVERT(0xCF USING cp1251), 40000))');
        putenv('MIGRATION_CHARSET_ENCODING_MAP={"db03_a_legacy.v":"standard"}');
        $this->migrate();
        $actual = $this->db->query('SELECT v FROM db03_a_legacy')->fetch_row()[0];
        self::assertSame(str_repeat('П', 40000), $actual);
        $type = $this->db->query("SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db03_a_legacy' AND COLUMN_NAME='v'")->fetch_row()[0];
        self::assertSame('mediumtext', $type);
    }

    public function testStandardConversionPreservesLatin1(): void
    {
        $this->db->query('CREATE TABLE db03_a_legacy (v VARCHAR(30)) CHARACTER SET latin1');
        $this->db->query('INSERT INTO db03_a_legacy VALUES (CONVERT(0xE9 USING latin1))');
        putenv('MIGRATION_CHARSET_ENCODING_MAP={"db03_a_legacy.v":"standard"}');
        $this->migrate();
        self::assertSame('é', $this->db->query('SELECT v FROM db03_a_legacy')->fetch_row()[0]);
    }

    public function testInterruptedMigrationRequiresRestore(): void
    {
        $marker = 'db03_charset_conversion_in_progress';
        $this->db->execute_query('INSERT INTO schema_migrations (version) VALUES (?)', [$marker]);
        try {
            $this->expectExceptionMessage('восстановите проверенный бэкап');
            $this->migrate();
        } finally {
            $this->db->execute_query('DELETE FROM schema_migrations WHERE version = ?', [$marker]);
        }
    }

    public function testBinaryChoiceRecoversUtf8Bytes(): void
    {
        $this->db->query('CREATE TABLE db03_a_legacy (v VARCHAR(300) NOT NULL DEFAULT \'\') CHARACTER SET cp1251');
        $this->db->query('INSERT INTO db03_a_legacy VALUES (CONVERT(0xD09FD180D0B8D0B2D0B5D182 USING cp1251))');
        putenv('MIGRATION_CHARSET_ENCODING_MAP={"db03_a_legacy.v":"binary"}');
        $this->migrate();
        self::assertSame('Привет', $this->db->query('SELECT v FROM db03_a_legacy')->fetch_row()[0]);
    }

    public function testBinaryChoiceRejectsInvalidUtf8BeforeChangingSchema(): void
    {
        $this->db->query('CREATE TABLE db03_a_legacy (v VARCHAR(30)) CHARACTER SET cp1251');
        $this->db->query('INSERT INTO db03_a_legacy VALUES (CONVERT(0xCFF0E8E2E5F2 USING cp1251))');
        $before = $this->db->query('SHOW CREATE TABLE db03_a_legacy')->fetch_row()[1];
        putenv('MIGRATION_CHARSET_ENCODING_MAP={"db03_a_legacy.v":"binary"}');
        try {
            $this->migrate();
            self::fail('Некорректные UTF-8 байты должны остановить миграцию.');
        } catch (RuntimeException $e) {
            self::assertNotSame('', $e->getMessage());
        }
        self::assertSame($before, $this->db->query('SHOW CREATE TABLE db03_a_legacy')->fetch_row()[1]);
    }
}
