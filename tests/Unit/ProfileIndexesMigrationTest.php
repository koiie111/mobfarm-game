<?php

use PHPUnit\Framework\TestCase;

final class ProfileIndexesMigrationTest extends TestCase
{
    private int $previousReportMode;
    protected function setUp(): void { $this->previousReportMode = (new mysqli_driver())->report_mode; }
    protected function tearDown(): void { mysqli_report($this->previousReportMode); }

    public function testMigrationIsIdempotentAndRatingUsesCoveringIndexes(): void
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $db->query("SET SESSION sql_mode=''");
        $migrate = require __DIR__ . '/../../migrations/0037_profile_indexes.php';
        $read = static fn() => $db->query("SELECT TABLE_NAME, INDEX_NAME, COLUMN_NAME, COLLATION FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND INDEX_NAME LIKE 'db0502\\_%' ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX")->fetch_all(MYSQLI_ASSOC);
        $before = $read();
        self::assertCount(14, $before);
        $migrate($db);
        $migrate($db);
        self::assertSame($before, $read());
        $db->begin_transaction();
        try {
            $digits = '(SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9)';
            $db->query("INSERT INTO kolhoz_user (nick,level,rating,dostig,tehnika,almaz) SELECT CONCAT('db05test',n), MOD(n,13), MOD(n,7), MOD(n,11), MOD(n,17), MOD(n,19) FROM (SELECT 1+a.n+10*b.n+100*c.n+1000*d.n n FROM $digits a CROSS JOIN $digits b CROSS JOIN $digits c CROSS JOIN $digits d) seq WHERE n<=1500");
            foreach (['level', 'dostig', 'tehnika', 'almaz'] as $sort) {
                foreach ([0, 500, 1490] as $offset) {
                    $order = "`$sort` DESC, rating DESC, id ASC LIMIT $offset, 10";
                    $expected = $db->query("SELECT * FROM kolhoz_user ORDER BY $order")->fetch_all(MYSQLI_ASSOC);
                    $actual = $db->query("SELECT id, `$sort` FROM kolhoz_user ORDER BY $order")->fetch_all(MYSQLI_ASSOC);
                    self::assertSame(array_column($expected, 'id'), array_column($actual, 'id'));
                    self::assertSame(array_column($expected, $sort), array_column($actual, $sort));
                    $plan = $db->query("EXPLAIN SELECT id, `$sort` FROM kolhoz_user ORDER BY $order")->fetch_assoc();
                    self::assertSame('index', $plan['type'], $sort);
                    self::assertSame('db0502_'.$sort.'_rating', $plan['key'], $sort);
                    self::assertStringContainsString('Using index', $plan['Extra']);
                }
            }
        } finally {
            $db->rollback();
            $db->close();
        }
    }
    public function testConflictingNameStopsEvenWhenAnotherIndexCoversTheColumn(): void
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $migrate = require __DIR__ . '/../../migrations/0037_profile_indexes.php';
        $db->query('ALTER TABLE kolhoz_user DROP INDEX db0502_pol, ADD INDEX db0502_pol (level), ADD INDEX db0502_pol_alt (pol)');
        try {
            $this->expectException(RuntimeException::class);
            $migrate($db);
        } finally {
            $db->query('ALTER TABLE kolhoz_user DROP INDEX db0502_pol, DROP INDEX db0502_pol_alt');
            $migrate($db);
            $db->close();
        }
    }

}
