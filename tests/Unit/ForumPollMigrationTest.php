<?php
final class ForumPollMigrationTest extends HttpTestCase
{
    protected function setUp(): void { self::resetDb(); }
    public function testFreshAndRepeatedMigrationPreserveVotes(): void
    {
        $db=self::db();
        $db->query('ALTER TABLE golos_var DROP COLUMN var5');
        $db->query("INSERT INTO golos_var (id_user,id_golos,var4) VALUES (3,42,'1')");
        $id=(int)$db->insert_id;
        $migrate=require __DIR__.'/../../migrations/0032_forum_poll_option.php';
        $migrate($db);
        self::assertSame(['1','0'],$db->query("SELECT var4,var5 FROM golos_var WHERE id=$id")->fetch_row());
        $db->query("UPDATE golos_var SET var5='1' WHERE id=$id");
        $migrate($db);
        self::assertSame(['1','1'],$db->query("SELECT var4,var5 FROM golos_var WHERE id=$id")->fetch_row());
        self::assertSame(1,(int)$db->query('SELECT COUNT(*) FROM golos_var WHERE id_golos=42')->fetch_row()[0]);
    }
    public function testIncompatibleFieldIsRejectedBeforeAlter(): void
    {
        $db=self::db();
        $db->query("ALTER TABLE golos_var MODIFY var5 VARCHAR(20) NOT NULL DEFAULT ''");
        $db->query("INSERT INTO golos_var (id_user,id_golos,var5) VALUES (3,42,'unchanged')");
        $mode=(new mysqli_driver())->report_mode;
        try { (require __DIR__.'/../../migrations/0032_forum_poll_option.php')($db); self::fail('Expected preflight refusal'); }
        catch (RuntimeException $e) { self::assertStringContainsString('golos_var.var5',$e->getMessage()); }
        self::assertSame($mode,(new mysqli_driver())->report_mode);
        self::assertSame('unchanged',$db->query('SELECT var5 FROM golos_var WHERE id_golos=42')->fetch_row()[0]);
    }
}
