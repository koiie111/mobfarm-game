<?php

use PHPUnit\Framework\TestCase;

final class QuestSchemaMigrationTest extends TestCase
{
    private int $previousReportMode;
    protected function setUp(): void { $this->previousReportMode = (new mysqli_driver())->report_mode; }
    protected function tearDown(): void { mysqli_report($this->previousReportMode); }

    public function testRepeatedMigrationPreservesCatalogAndUnknownOrigin(): void
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $db->query("INSERT INTO kolhoz_warehouse (id_user,id_plant,count,arena) VALUES (3,5,10,'0')");
        $warehouse = (int)$db->insert_id;
        $db->query('INSERT INTO zadaniy (id_plant,level,count,priz) VALUES (5,1,2,123456789012345678901234567890.123456)');
        $quest = (int)$db->insert_id;
        try {
            $migration = require __DIR__ . '/../../migrations/0014_quest_schema.php';
            $migration($db);
            $migration($db);
            self::assertNull($db->execute_query('SELECT shop FROM kolhoz_warehouse WHERE id=?', [$warehouse])->fetch_row()[0]);
            self::assertSame('123456789012345678901234567890.123456', $db->execute_query('SELECT priz FROM zadaniy WHERE id=?', [$quest])->fetch_row()[0]);
            try {
                $db->query('INSERT INTO zadaniy (id_plant,count,priz) VALUES (5,0,1)');
                self::fail('Нулевое количество вызывает деление на ноль.');
            } catch (mysqli_sql_exception $e) {
                self::assertSame(3819, $e->getCode());
            }
        } finally {
            $db->execute_query('DELETE FROM kolhoz_warehouse WHERE id=?', [$warehouse]);
            $db->execute_query('DELETE FROM zadaniy WHERE id=?', [$quest]);
            $db->close();
        }
    }
}
