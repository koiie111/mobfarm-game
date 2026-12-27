<?php

use PHPUnit\Framework\TestCase;

/** Проверяется только в отдельном tmpfs-проекте tests/docker-compose.numeric.yml. */
final class StrictDefaultsMigrationTest extends TestCase
{
    public function testPreflightReplayAndSparseInserts(): void
    {
        if (getenv('MIGRATION_NUMERIC_TEST_ISOLATED') !== '1') self::markTestSkipped('Нужна изолированная анонимная БД');
        $db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $db->set_charset('utf8mb4');
        $schema = 'kolhoz_test_numeric_' . bin2hex(random_bytes(4));
        $tables = ['arena_h', 'tmp_arena', 'kolhoz_user', 'kolhoz_vin', 'kolhoz_loc_money', 'kolhoz_loc_rubies', 'oxota', 'kolhoz_lab_o', 'kolhoz_lab_m', 'kolhoz_lab_t'];
        $db->query("CREATE DATABASE `$schema`");
        try {
            foreach ($tables as $table) $db->query("CREATE TABLE `$schema`.`$table` LIKE `kolhoz_test`.`$table`");
            $db->select_db($schema);
            $db->query('ALTER TABLE kolhoz_user ALTER COLUMN search_accelerator DROP DEFAULT, ALTER COLUMN diamond SET DEFAULT 7');
            $db->query('ALTER TABLE kolhoz_lab_t MODIFY `104` INT NOT NULL');
            $migrate = require __DIR__ . '/../../migrations/0038_strict_insert_defaults.php';
            try {
                $migrate($db);
                self::fail('Несовместимая схема должна быть отклонена');
            } catch (RuntimeException $e) {
                self::assertStringContainsString('kolhoz_lab_t.104', $e->getMessage());
            }
            self::assertNull($db->query("SELECT COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='search_accelerator'")->fetch_row()[0]);
            $db->query('ALTER TABLE kolhoz_lab_t MODIFY `104` VARCHAR(32) NOT NULL');
            $migrate($db);
            $migrate($db);
            self::assertSame('7', $db->query("SELECT COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='diamond'")->fetch_row()[0]);
            $db->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
            $db->query("INSERT INTO kolhoz_user SET nick='db09', password='test', email='db09@example.invalid', pol='1', money=500000, rubies=5000, status='0', id_prig=0");
            $user = $db->insert_id;
            $values = $db->query("SELECT search_accelerator,diamond,color_nick FROM kolhoz_user WHERE id=$user")->fetch_row();
            self::assertSame(['0', '7', ''], array_map('strval', $values));
            foreach (['kolhoz_vin', 'kolhoz_loc_money', 'kolhoz_loc_rubies'] as $table) {
                $db->query("INSERT INTO `$table` SET id_user=$user");
                self::assertSame(['0', '0', '0', '0', '0'], array_map('strval', $db->query("SELECT product,acceleration,start_time,end_time,results FROM `$table` WHERE id_user=$user")->fetch_row()));
            }
            foreach (['kolhoz_lab_o', 'kolhoz_lab_m', 'kolhoz_lab_t'] as $table) {
                $db->query("INSERT INTO `$table` SET id_user=$user");
                self::assertSame(['', ''], $db->query("SELECT `5`,`104` FROM `$table` WHERE id_user=$user")->fetch_row());
            }
            $db->query("INSERT INTO oxota (ids,time_s,date_r) VALUES ($user,1,1)");
            self::assertSame(['0', '0'], array_map('strval', $db->query("SELECT time,zvereu_ubito FROM oxota WHERE ids=$user")->fetch_row()));
        } finally {
            $db->select_db(TEST_DB_NAME);
            $db->query("DROP DATABASE `$schema`");
            $db->close();
        }
    }
}
