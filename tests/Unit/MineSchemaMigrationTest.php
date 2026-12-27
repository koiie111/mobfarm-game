<?php

use PHPUnit\Framework\TestCase;

final class MineSchemaMigrationTest extends TestCase
{
    private int $previousReportMode;
    protected function setUp(): void { $this->previousReportMode = (new mysqli_driver())->report_mode; }
    protected function tearDown(): void { mysqli_report($this->previousReportMode); }

    public function testEnergyPreservesFractionalCost(): void
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $db->begin_transaction();
        try {
            $db->query('UPDATE kolhoz_user SET energi=1 WHERE id=3');
            $db->query('UPDATE kolhoz_user SET energi=energi-0.20 WHERE id=3');
            self::assertSame('0.80', $db->query('SELECT energi FROM kolhoz_user WHERE id=3')->fetch_row()[0]);
        } finally {
            $db->rollback();
            $db->close();
        }
    }

    public function testMigrationIsIdempotentAndPreservesExistingData(): void
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $db->set_charset('utf8mb4');
        $before = $db->query('SELECT money,rubies FROM kolhoz_user WHERE id=3')->fetch_assoc();
        $db->query("INSERT INTO kolhoz_quarry (name,cena,`count`) VALUES ('Тестовый ресурс', 123456789012345678901234567890.123456, 1)");
        $id = (int)$db->insert_id;
        try {
            $migration = require __DIR__ . '/../../migrations/0011_mine_schema.php';
            $migration($db);
            $migration($db);
            self::assertSame($before, $db->query('SELECT money,rubies FROM kolhoz_user WHERE id=3')->fetch_assoc());
            $row = $db->execute_query('SELECT name,cena FROM kolhoz_quarry WHERE id=?', [$id])->fetch_assoc();
            self::assertSame('Тестовый ресурс', $row['name']);
            self::assertSame('123456789012345678901234567890.123456', $row['cena']);
            $columns = $db->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
                AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME IN ('bomber','count_cp2','cvest5','energi','last_mine','last_recipes','magnet','mine','time_cp2','umoney2')")->fetch_all(MYSQLI_NUM);
            self::assertCount(10, $columns);
            $db->query('INSERT INTO kolhoz_mine (id_user,bomb) VALUES (3,1)');
            $mineId = (int)$db->insert_id;
            try {
                self::assertSame(1, (int)$db->execute_query('SELECT bomb FROM kolhoz_mine WHERE id=?', [$mineId])->fetch_row()[0]);
            } finally {
                $db->execute_query('DELETE FROM kolhoz_mine WHERE id=?', [$mineId]);
            }
            try {
                $db->query("INSERT INTO kolhoz_quarry (name,`count`) VALUES ('Тест',0)");
                self::fail('Нулевое количество руды вызывает деление на ноль.');
            } catch (mysqli_sql_exception $e) {
                self::assertSame(3819, $e->getCode());
            }
        } finally {
            $db->execute_query('DELETE FROM kolhoz_quarry WHERE id=?', [$id]);
            $db->close();
        }
    }
}
