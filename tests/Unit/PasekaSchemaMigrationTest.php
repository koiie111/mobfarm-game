<?php

use PHPUnit\Framework\TestCase;

final class PasekaSchemaMigrationTest extends TestCase
{
    private int $previousReportMode;
    protected function setUp(): void { $this->previousReportMode = (new mysqli_driver())->report_mode; }
    protected function tearDown(): void { mysqli_report($this->previousReportMode); }

    public function testRepeatedMigrationPreservesHiveAndPaymentState(): void
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $before = $db->query('SELECT paseka_time,zkl FROM kolhoz_user WHERE id=3')->fetch_assoc();
        $db->query("INSERT INTO kolhoz_paseka_belts (id_user,product,start_time,end_time,acceleration,results) VALUES (3,1,123,456,1,123456789012345678901234567890)");
        $id = (int)$db->insert_id;
        try {
            $migration = require __DIR__ . '/../../migrations/0013_paseka_schema.php';
            $migration($db);
            $migration($db);
            self::assertSame($before, $db->query('SELECT paseka_time,zkl FROM kolhoz_user WHERE id=3')->fetch_assoc());
            $row = $db->execute_query('SELECT product,start_time,end_time,acceleration,results FROM kolhoz_paseka_belts WHERE id=?', [$id])->fetch_assoc();
            self::assertSame(1, (int)$row['product']);
            self::assertSame(1, (int)$row['acceleration']);
            self::assertSame('123456789012345678901234567890', $row['results']);
        } finally {
            $db->execute_query('DELETE FROM kolhoz_paseka_belts WHERE id=?', [$id]);
            $db->close();
        }
    }
}
