<?php
final class ActionClaimMigrationTest extends HttpTestCase
{
    private function migrate(): void { (require __DIR__.'/../../migrations/0033_action_claim.php')(self::db()); }
    public function testFreshRepeatAndPreservation(): void
    {
        $db=self::db();
        $db->query('DROP TABLE kolhoz_action_claim');
        $this->migrate();
        $hash=hash('sha256','synthetic nonce',true);
        $db->execute_query('INSERT INTO kolhoz_action_claim (token_hash,user_id,scope,expires) VALUES (?,?,?,?)',[$hash,3,'test.action',2000000000]);
        $this->migrate();
        $row=$db->execute_query('SELECT user_id,scope,expires FROM kolhoz_action_claim WHERE token_hash=?',[$hash])->fetch_assoc();
        self::assertSame(['user_id'=>3,'scope'=>'test.action','expires'=>2000000000],array_map(static fn($v)=>is_numeric($v)?(int)$v:$v,$row));
        self::assertSame('InnoDB',$db->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_action_claim'")->fetch_row()[0]);
        $db->begin_transaction();
        $db->execute_query('INSERT INTO kolhoz_action_claim (token_hash,user_id,scope,expires) VALUES (?,?,?,?)',[hash('sha256','rollback nonce',true),3,'test.action',2000000000]);
        $db->rollback();
        self::assertSame(1,(int)$db->query('SELECT COUNT(*) FROM kolhoz_action_claim')->fetch_row()[0]);
        $mode=(new mysqli_driver())->report_mode;
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {$db->execute_query('INSERT INTO kolhoz_action_claim (token_hash,user_id,scope,expires) VALUES (?,?,?,?)',[$hash,3,'test.action',2000000000]); self::fail('duplicate accepted');}
        catch (mysqli_sql_exception $e) {self::assertSame(1062,$e->getCode());}
        finally {mysqli_report($mode);}
    }
    public function testMissingExpiryIndexIsRejected(): void
    {
        $db=self::db();
        $db->query('ALTER TABLE kolhoz_action_claim DROP INDEX expiry');
        try {$this->migrate(); self::fail('expected refusal');}
        catch (RuntimeException $e) {self::assertStringContainsString('несовместимая kolhoz_action_claim',$e->getMessage());}
        $db->query('ALTER TABLE kolhoz_action_claim ADD KEY expiry (expires)');
    }
    public function testIncompatibleSchemaIsRejectedWithoutChangingRows(): void
    {
        $db=self::db();
        $db->query('DROP TABLE kolhoz_action_claim');
        $db->query('CREATE TABLE kolhoz_action_claim (token_hash VARBINARY(32) NOT NULL PRIMARY KEY, user_id INT UNSIGNED NOT NULL, scope VARCHAR(128) NOT NULL, expires INT UNSIGNED NOT NULL, KEY expiry (expires)) ENGINE=InnoDB');
        $db->query("INSERT INTO kolhoz_action_claim VALUES ('synthetic',3,'example',123)");
        $mode=(new mysqli_driver())->report_mode;
        try {$this->migrate(); self::fail('expected refusal');}
        catch (RuntimeException $e) {self::assertStringContainsString('несовместимая kolhoz_action_claim',$e->getMessage());}
        self::assertSame($mode,(new mysqli_driver())->report_mode);
        self::assertSame('synthetic',$db->query('SELECT token_hash FROM kolhoz_action_claim')->fetch_row()[0]);
    }
}
