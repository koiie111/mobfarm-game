<?php

use PHPUnit\Framework\TestCase;

final class ForumVisitMigrationTest extends TestCase
{
    private mysqli $db;
    private int $previousReportMode;
    private int $forumId;
    private string $version = '0010_forum_visits.php';

    protected function setUp(): void
    {
        $this->previousReportMode = (new mysqli_driver())->report_mode;
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $this->db->set_charset('utf8mb4');
        $this->db->query("INSERT INTO kolhoz_forum (type,name,visit) VALUES ('tema','Тест',',3,,13,03,13,')");
        $this->forumId = (int)$this->db->insert_id;
        $this->db->execute_query('DELETE FROM schema_migrations WHERE version=?', [$this->version]);
        putenv('MIGRATION_FORUM_WRITES_STOPPED');
    }

    protected function tearDown(): void
    {
        $this->db->execute_query('DELETE FROM kolhoz_forum WHERE id=?', [$this->forumId]);
        $this->db->execute_query('INSERT IGNORE INTO schema_migrations (version) VALUES (?)', [$this->version]);
        $this->db->close();
        putenv('MIGRATION_FORUM_WRITES_STOPPED');
        mysqli_report($this->previousReportMode);
    }

    private function migrate(): void
    {
        $migration = require __DIR__ . '/../../migrations/0010_forum_visits.php';
        $migration($this->db);
    }

    public function testBackfillPreservesCsvAndIsIdempotent(): void
    {
        try {
            $this->migrate();
            self::fail('Перенос без остановки записи должен быть запрещён.');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('остановите запись', $e->getMessage());
        }
        putenv('MIGRATION_FORUM_WRITES_STOPPED=1');
        $this->migrate();
        $this->migrate();
        $rows = $this->db->execute_query('SELECT id_user FROM kolhoz_forum_visit WHERE id_forum=? ORDER BY id_user', [$this->forumId])->fetch_all(MYSQLI_NUM);
        self::assertSame([[3], [13]], $rows);
        self::assertSame(',3,,13,03,13,', $this->db->execute_query('SELECT visit FROM kolhoz_forum WHERE id=?', [$this->forumId])->fetch_row()[0]);
        // Повтор после отметки версии не должен возвращать устаревший CSV в живые данные.
        $this->db->execute_query('INSERT INTO schema_migrations (version) VALUES (?)', [$this->version]);
        $this->db->execute_query('DELETE FROM kolhoz_forum_visit WHERE id_forum=? AND id_user=13', [$this->forumId]);
        $this->migrate();
        self::assertSame(1, $this->db->execute_query('SELECT COUNT(*) FROM kolhoz_forum_visit WHERE id_forum=?', [$this->forumId])->fetch_row()[0]);
    }

    public function testUnexpectedConstraintsStopBeforeBackfill(): void
    {
        $this->db->query('ALTER TABLE kolhoz_forum_visit ADD CONSTRAINT db08_test_check CHECK (id_user > 0)');
        putenv('MIGRATION_FORUM_WRITES_STOPPED=1');
        try {
            try {
                $this->migrate();
                self::fail('Неожиданное ограничение должно остановить перенос.');
            } catch (RuntimeException $e) {
                self::assertStringContainsString('неожиданные ограничения', $e->getMessage());
            }
            self::assertSame(0, $this->db->execute_query('SELECT COUNT(*) FROM kolhoz_forum_visit WHERE id_forum=?', [$this->forumId])->fetch_row()[0]);
        } finally {
            $this->db->query('ALTER TABLE kolhoz_forum_visit DROP CHECK db08_test_check');
        }
    }

    public function testInvalidCsvStopsBeforeBackfill(): void
    {
        $this->db->execute_query("UPDATE kolhoz_forum SET visit=',3,invalid,13' WHERE id=?", [$this->forumId]);
        putenv('MIGRATION_FORUM_WRITES_STOPPED=1');
        try {
            $this->migrate();
            self::fail('Некорректная отметка должна остановить перенос.');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('некорректная отметка', $e->getMessage());
        }
        self::assertSame(0, $this->db->execute_query('SELECT COUNT(*) FROM kolhoz_forum_visit WHERE id_forum=?', [$this->forumId])->fetch_row()[0]);
    }
}
