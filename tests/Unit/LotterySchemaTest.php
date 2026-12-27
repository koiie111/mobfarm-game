<?php

require_once __DIR__ . '/../../inc/db.php';
require_once __DIR__ . '/../../inc/lib/wallet.php';
require_once __DIR__ . '/../Support/lottery_schema_draw.php';

final class LotterySchemaTest extends HttpTestCase
{
    private int $previousReportMode;
    protected function setUp(): void { self::resetDb(); $this->previousReportMode = (new mysqli_driver())->report_mode; }
    protected function tearDown(): void
    {
        unset($GLOBALS['ku'], $GLOBALS['mc'], $GLOBALS['schema_draw_random'], $GLOBALS['schema_draw_index']);
        mysqli_report($this->previousReportMode);
        parent::tearDown();
    }

    public function testIncompatibleJournalIsRejectedWithoutChangingItsData(): void
    {
        $db=self::db();
        $db->query('ALTER TABLE kolhoz_lottery MODIFY nick VARCHAR(255) CHARACTER SET latin1 NOT NULL');
        $db->query("INSERT INTO kolhoz_lottery (nick,present,time) VALUES ('retained',100,1)");
        $mode=(new mysqli_driver())->report_mode;
        try {
            (require __DIR__ . '/../../migrations/0021_lottery_log.php')($db);
            self::fail('Несовместимая кодировка должна вызвать отказ');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('kolhoz_lottery', $e->getMessage());
        }
        self::assertSame($mode,(new mysqli_driver())->report_mode);
        self::assertSame(['retained','100'], $db->query('SELECT nick,present FROM kolhoz_lottery')->fetch_row());
    }

    public function testRealDrawLogsEmojiAndMissingUserId(): void
    {
        self::assertNotFalse(db_connect(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME));
        $nick="Игрок'🌾";
        db_exec('UPDATE kolhoz_user SET nick=?, money=20000000, rubies=100, level=35 WHERE id=3', [$nick]);
        db_exec("INSERT INTO kolhoz_collective (id,name,money,rubies) VALUES (9001,'anonymous',0,50)");
        $GLOBALS['ku'] = db_row('SELECT * FROM kolhoz_user WHERE id=3');
        $GLOBALS['mc'] = db_row('SELECT * FROM kolhoz_collective WHERE id=9001');
        \LotterySchemaHarness\draw([3 => 200, 5 => 20, 11 => 5, 13 => 5]);
        $rows = db_all('SELECT nick,present,id_user FROM kolhoz_lottery ORDER BY present DESC');
        self::assertCount(2, $rows);
        self::assertSame($nick, $rows[0]['nick']);
        self::assertSame('10000', (string)$rows[0]['present']);
        self::assertSame('3', (string)$rows[0]['id_user']);
        self::assertSame($nick, $rows[1]['nick']);
        self::assertSame('5000', (string)$rows[1]['present']);
        self::assertNull($rows[1]['id_user']);
        $migration = require __DIR__ . '/../../migrations/0021_lottery_log.php';
        $migration($GLOBALS['db']);
        self::assertSame(2, (int)db_val('SELECT COUNT(*) FROM kolhoz_lottery'));
    }
}
