<?php

use PHPUnit\Framework\TestCase;

final class QueryIndexesMigrationTest extends TestCase
{
    private int $previousReportMode;
    protected function setUp(): void { $this->previousReportMode = (new mysqli_driver())->report_mode; }
    protected function tearDown(): void { mysqli_report($this->previousReportMode); }

    public function testIndexesAreIdempotentAndUsable(): void
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $before = $db->query('SELECT COUNT(*) FROM kolhoz_warehouse')->fetch_row()[0];
        $readIndexes = static function () use ($db): array {
            return $db->query("SELECT TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART
                FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND LEFT(INDEX_NAME, 5) = 'db05_'
                ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX")->fetch_all(MYSQLI_ASSOC);
        };
        $first = $readIndexes();
        $migrate = require __DIR__ . '/../../migrations/0009_query_indexes.php';
        $migrate($db);
        $migrate($db);
        self::assertSame($first, $readIndexes());
        self::assertSame($before, $db->query('SELECT COUNT(*) FROM kolhoz_warehouse')->fetch_row()[0]);
        $expected = [
            ['kolhoz_warehouse', 'db05_user_arena_fish', ['id_user', 'arena', 'fish']],
            ['kolhoz_petground', 'db05_user_pet', ['id_user', 'id_pet']],
            ['kolhoz_mail', 'db05_user_read_time', ['id_user', 'read', 'time']],
            ['kolhoz_chat', 'db05_mother_type_time', ['mother', 'type', 'time']],
            ['kolhoz_chat_viewers', 'db05_user_room', ['id_user', 'id_room']],
            ['kolhoz_forum', 'db05_mother_type_pin_time', ['mother', 'type', 'pined', 'time_obnov']],
        ];
        foreach ($expected as [$table, $index, $columns]) {
            $parts = array_values(array_filter($first, static fn(array $row): bool => $row['TABLE_NAME'] === $table && $row['INDEX_NAME'] === $index));
            self::assertSame($columns, array_column($parts, 'COLUMN_NAME'));
            self::assertSame(array_fill(0, count($columns), null), array_column($parts, 'SUB_PART'));
        }
        $plan = $db->query("EXPLAIN SELECT * FROM kolhoz_warehouse FORCE INDEX (db05_user_arena_fish)
            WHERE id_user=4 AND arena='0' AND fish='0'")->fetch_assoc();
        self::assertSame('db05_user_arena_fish', $plan['key']);
        self::assertSame('ref', $plan['type']);
        $db->close();
    }
    public function testEquivalentExistingIndexIsNotDuplicated(): void
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $migrate = require __DIR__ . '/../../migrations/0009_query_indexes.php';
        $db->query('ALTER TABLE kolhoz_collective_user DROP INDEX db05_user, ADD INDEX db05_equivalent (id_user, id_collective)');
        try {
            $migrate($db);
            $row = $db->query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_collective_user' AND INDEX_NAME='db05_user'")->fetch_row();
            self::assertSame(0, (int)$row[0]);
        } finally {
            $db->query('ALTER TABLE kolhoz_collective_user DROP INDEX db05_equivalent');
            $migrate($db);
            $db->close();
        }
    }
}
