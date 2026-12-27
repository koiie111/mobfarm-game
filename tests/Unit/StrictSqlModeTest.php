<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../inc/db.php';

final class StrictSqlModeTest extends TestCase
{
    private int $previousReportMode;

    protected function setUp(): void
    {
        // Другие тесты могут менять глобальный режим mysqli после require db.php.
        $this->previousReportMode = (new mysqli_driver())->report_mode;
        mysqli_report(MYSQLI_REPORT_OFF);
        self::assertNotFalse(db_connect(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME));
        self::assertTrue(db_query('CREATE TEMPORARY TABLE db09_mode (n INT NOT NULL, name VARCHAR(3) NOT NULL) ENGINE=InnoDB'));
    }

    protected function tearDown(): void
    {
        mysqli_report($this->previousReportMode);
    }

    public function testRuntimeModeRejectsInvalidWrites(): void
    {
        $modes = explode(',', (string)db_val('SELECT @@SESSION.sql_mode'));
        foreach (['STRICT_TRANS_TABLES', 'NO_ZERO_IN_DATE', 'NO_ZERO_DATE', 'ERROR_FOR_DIVISION_BY_ZERO'] as $mode) {
            self::assertContains($mode, $modes);
        }
        self::assertNotContains('ONLY_FULL_GROUP_BY', $modes);
        self::assertFalse(db_query("INSERT INTO db09_mode VALUES ('', 'ok')"));
        self::assertFalse(db_query("INSERT INTO db09_mode VALUES (1, 'long')"));
        self::assertFalse(db_query("INSERT INTO db09_mode (n) VALUES (1)"));
        self::assertTrue(db_query('CREATE TEMPORARY TABLE db09_dates (d DATE NOT NULL, n INT NOT NULL) ENGINE=InnoDB'));
        self::assertFalse(db_query("INSERT INTO db09_dates VALUES ('0000-00-00', 1)"));
        self::assertFalse(db_query("INSERT INTO db09_dates VALUES ('2020-00-01', 1)"));
        self::assertFalse(db_query("INSERT INTO db09_dates VALUES ('2020-01-01', 1/0)"));
        self::assertSame(0, (int)db_val('SELECT COUNT(*) FROM db09_dates'));
        self::assertSame(0, (int)db_val('SELECT COUNT(*) FROM db09_mode'));
    }
}
