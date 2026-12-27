<?php

use PHPUnit\Framework\TestCase;

final class ArenaSchemaMigrationTest extends TestCase
{
    private int $previousReportMode;
    protected function setUp(): void { $this->previousReportMode = (new mysqli_driver())->report_mode; }
    protected function tearDown(): void { mysqli_report($this->previousReportMode); }

    public function testRepeatedMigrationPreservesMessagesAndPlayerFields(): void
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $db->set_charset('utf8mb4');
        $before = $db->query('SELECT hp,hp_time,tachka,time_tachka FROM kolhoz_user WHERE id=3')->fetch_assoc();
        $db->query("INSERT INTO msg_arena (usr,oponent,msg,time) VALUES ('a','b','Тест 🌱',1)");
        $id = (int)$db->insert_id;
        try {
            $migration = require __DIR__ . '/../../migrations/0012_arena_schema.php';
            $migration($db);
            $migration($db);
            self::assertSame($before, $db->query('SELECT hp,hp_time,tachka,time_tachka FROM kolhoz_user WHERE id=3')->fetch_assoc());
            self::assertSame('Тест 🌱', $db->execute_query('SELECT msg FROM msg_arena WHERE id=?', [$id])->fetch_row()[0]);
        } finally {
            $db->execute_query('DELETE FROM msg_arena WHERE id=?', [$id]);
            $db->close();
        }
    }
}
