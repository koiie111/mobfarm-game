<?php

use PHPUnit\Framework\TestCase;

final class Utf8mb3MigrationTest extends TestCase
{
    private mysqli $db;
    private int $previousReportMode;

    protected function setUp(): void
    {
        $this->previousReportMode = (new mysqli_driver())->report_mode;
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $this->db->set_charset('utf8mb4');
        putenv('MIGRATION_CHARSET_BACKUP_VERIFIED=1'); // Тестовая БД создана из фикстуры.
    }

    protected function tearDown(): void
    {
        $this->db->query('DROP TABLE IF EXISTS db03_a_probe, db03_z_probe');
        $this->db->close();
        putenv('MIGRATION_CHARSET_BACKUP_VERIFIED');
        mysqli_report($this->previousReportMode);
    }

    private function migrate(): void
    {
        $migration = require __DIR__ . '/../../migrations/0007_utf8mb3.php';
        $migration($this->db);
    }

    public function testCollisionStopsBeforeAnyRealTableChanges(): void
    {
        $this->db->query("CREATE TABLE db03_a_probe (value VARCHAR(20)) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin");
        $this->db->query("CREATE TABLE db03_z_probe (value VARCHAR(20) NOT NULL UNIQUE) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin");
        $this->db->query("INSERT INTO db03_z_probe VALUES ('e'), ('é')");
        $before = $this->db->query('SHOW CREATE TABLE db03_a_probe')->fetch_row()[1];
        try {
            $this->migrate();
            self::fail('Коллизия должна остановить миграцию.');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('конфликт уникального индекса', $e->getMessage());
        }
        self::assertSame($before, $this->db->query('SHOW CREATE TABLE db03_a_probe')->fetch_row()[1]);
    }

    public function testWideIndexStopsBeforeAnyRealTableChanges(): void
    {
        $this->db->query("CREATE TABLE db03_a_probe (value VARCHAR(20)) CHARACTER SET utf8mb3");
        $this->db->query("CREATE TABLE db03_z_probe (value VARCHAR(800), UNIQUE KEY (value)) CHARACTER SET utf8mb3");
        $before = $this->db->query('SHOW CREATE TABLE db03_a_probe')->fetch_row()[1];
        try {
            $this->migrate();
            self::fail('Слишком длинный индекс должен остановить миграцию.');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('проверка схемы', $e->getMessage());
        }
        self::assertSame($before, $this->db->query('SHOW CREATE TABLE db03_a_probe')->fetch_row()[1]);
    }

    public function testBackupConfirmationRequired(): void
    {
        $this->db->query("CREATE TABLE db03_a_probe (value VARCHAR(20)) CHARACTER SET utf8mb3");
        $before = $this->db->query('SHOW CREATE TABLE db03_a_probe')->fetch_row()[1];
        putenv('MIGRATION_CHARSET_BACKUP_VERIFIED');
        try {
            $this->migrate();
            self::fail('Без подтверждения бэкапа миграция должна остановиться.');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('бэкап', $e->getMessage());
        }
        self::assertSame($before, $this->db->query('SHOW CREATE TABLE db03_a_probe')->fetch_row()[1]);
    }

    public function testWideColumnsPreserveDefaultAndExistingValues(): void
    {
        $this->db->query("CREATE TABLE db03_a_probe (id INT PRIMARY KEY, value VARCHAR(300) NOT NULL DEFAULT 'привет', nullable_value VARCHAR(300) DEFAULT NULL) CHARACTER SET utf8mb3");
        $this->db->query('INSERT INTO db03_a_probe (id) VALUES (1)');
        $this->migrate();
        $this->db->query('INSERT INTO db03_a_probe (id) VALUES (2)');
        $rows = $this->db->query('SELECT value, nullable_value FROM db03_a_probe ORDER BY id')->fetch_all(MYSQLI_ASSOC);
        self::assertSame([['value' => 'привет', 'nullable_value' => null], ['value' => 'привет', 'nullable_value' => null]], $rows);
        $type = $this->db->query("SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db03_a_probe' AND COLUMN_NAME='value'")->fetch_row()[0];
        self::assertSame('text', $type);
    }

    public function testEmojiStoredInChatForumAndMail(): void
    {
        $this->db->begin_transaction();
        try {
            foreach (['kolhoz_chat', 'kolhoz_forum', 'kolhoz_mail'] as $table) {
                $this->db->execute_query("INSERT INTO `$table` (msg) VALUES (?)", ['Привет 🌱']);
                $id = $this->db->insert_id;
                $row = $this->db->execute_query("SELECT msg FROM `$table` WHERE id = ?", [$id])->fetch_row();
                self::assertSame('Привет 🌱', $row[0]);
            }
        } finally {
            $this->db->rollback();
        }
    }
}
