<?php
final class PetPresenceMigrationTest extends HttpTestCase
{
    public function testFreshAndRepeatedMigrationPreserveExistingValues(): void
    {
        $db=self::db();
        $db->query('ALTER TABLE kolhoz_user DROP COLUMN pet');
        $migrate=require __DIR__.'/../../migrations/0031_pet_presence.php';
        $migrate($db);
        self::assertSame('0',(string)$db->query('SELECT pet FROM kolhoz_user WHERE id=3')->fetch_row()[0]);
        $db->query('UPDATE kolhoz_user SET pet=1 WHERE id=3');
        $migrate($db);
        self::assertSame('1',(string)$db->query('SELECT pet FROM kolhoz_user WHERE id=3')->fetch_row()[0]);
        self::assertSame(1,(int)$db->query('SELECT COUNT(*) FROM kolhoz_user WHERE id=3 AND pet=1')->fetch_row()[0]);
    }
    public function testIncompatibleColumnIsRejectedWithoutChangingData(): void
    {
        $db=self::db();
        $db->query('ALTER TABLE kolhoz_user MODIFY pet VARCHAR(10) NOT NULL DEFAULT \'0\'');
        $db->query("UPDATE kolhoz_user SET pet='legacy' WHERE id=3");
        $previous=(new mysqli_driver())->report_mode;
        try {
            (require __DIR__.'/../../migrations/0031_pet_presence.php')($db);
            self::fail('Expected preflight refusal');
        } catch (RuntimeException $e) { self::assertStringContainsString('kolhoz_user.pet',$e->getMessage()); }
        self::assertSame($previous,(new mysqli_driver())->report_mode);
        self::assertSame('legacy',$db->query('SELECT pet FROM kolhoz_user WHERE id=3')->fetch_row()[0]);
    }
}
