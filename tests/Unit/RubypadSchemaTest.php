<?php

final class RubypadSchemaTest extends HttpTestCase
{
    private int $previousReportMode;
    protected function setUp(): void { $this->previousReportMode = (new mysqli_driver())->report_mode; }
    protected function tearDown(): void { mysqli_report($this->previousReportMode); parent::tearDown(); }

    public function testOneStatePerUserAndRepeatedMigrationPreservesIt(): void
    {
        $db = self::db();
        $db->query('INSERT INTO kolhoz_podarok (user_id,last_auth,stage) VALUES (3,1700000000,5)');
        $migration = require __DIR__ . '/../../migrations/0025_rubypad_schema.php';
        $migration($db);
        $migration($db);
        $row = $db->query('SELECT last_auth,stage FROM kolhoz_podarok WHERE user_id=3')->fetch_assoc();
        self::assertSame(['last_auth'=>'1700000000','stage'=>'5'], $row);
        try { $db->query('INSERT INTO kolhoz_podarok (user_id,last_auth,stage) VALUES (3,0,1)'); self::fail('Duplicate user state'); }
        catch (mysqli_sql_exception $e) { self::assertSame(1062, $e->getCode()); }
        $db->query('INSERT INTO kolhoz_podarok (user_id) VALUES (4)');
        self::assertSame(['last_auth'=>'0','stage'=>'1'], $db->query('SELECT last_auth,stage FROM kolhoz_podarok WHERE user_id=4')->fetch_assoc());
    }
}
