<?php

final class HelperCountersSchemaTest extends HttpTestCase
{
    protected function setUp(): void { self::resetDb(); }
    private function migrate(): void { (require __DIR__ . '/../../migrations/0029_helper_counters.php')(self::db()); }

    public function testFreshAndRepeatedMigrationPreserveValues(): void
    {
        $db = self::db();
        $db->query('ALTER TABLE kolhoz_user DROP COLUMN soiler2, DROP COLUMN udob');
        $this->migrate();
        self::assertSame(['0', '0'], $db->query('SELECT soiler2,udob FROM kolhoz_user WHERE id=3')->fetch_row());
        $max = str_repeat('9', 65);
        $stmt = $db->prepare('UPDATE kolhoz_user SET soiler2=10,udob=? WHERE id=3');
        $stmt->bind_param('s', $max); $stmt->execute();
        $this->migrate(); $this->migrate();
        self::assertSame(['10', $max], $db->query('SELECT soiler2,udob FROM kolhoz_user WHERE id=3')->fetch_row());
    }

    public function testIncompatibleColumnIsRejectedBeforeAddingTheOther(): void
    {
        $db = self::db();
        $db->query('ALTER TABLE kolhoz_user DROP COLUMN udob, MODIFY soiler2 VARCHAR(70) NOT NULL DEFAULT "0"');
        $value = str_repeat('9', 65);
        $stmt = $db->prepare('UPDATE kolhoz_user SET soiler2=? WHERE id=3');
        $stmt->bind_param('s', $value); $stmt->execute();
        try { $this->migrate(); self::fail('Несовместимая схема должна вызвать отказ'); }
        catch (RuntimeException $e) { self::assertStringContainsString('soiler2', $e->getMessage()); }
        self::assertSame($value, $db->query('SELECT soiler2 FROM kolhoz_user WHERE id=3')->fetch_row()[0]);
        self::assertSame(0, (int)$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='udob'")->fetch_row()[0]);
    }
    public function testJournalIsIdempotentAndStoresUnicodeWithoutLoss(): void
    {
        $db = self::db();
        $db->query('DROP TABLE kolhoz_journal');
        $this->migrate();
        $stmt = $db->prepare('INSERT INTO kolhoz_journal (id_user,works,garden,time) VALUES (?,?,?,?)');
        $user = 3; $works = 'Урожай 🍎'; $garden = 'Ярило 🌱'; $time = 2147483648;
        $stmt->bind_param('issi', $user, $works, $garden, $time); $stmt->execute();
        $this->migrate();
        self::assertSame([$works, $garden, '2147483648'], $db->query('SELECT works,garden,time FROM kolhoz_journal')->fetch_row());
    }

    public function testBadJournalRefusesBeforeAddingMissingCounters(): void
    {
        $db = self::db();
        $db->query('DROP TABLE kolhoz_journal');
        $db->query('ALTER TABLE kolhoz_user DROP COLUMN udob');
        $db->query('CREATE TABLE kolhoz_journal (id INT NOT NULL PRIMARY KEY) ENGINE=InnoDB');
        $db->query('INSERT INTO kolhoz_journal VALUES (123)');
        try { $this->migrate(); self::fail('Несовместимый журнал должен вызвать отказ'); }
        catch (RuntimeException $e) { self::assertStringContainsString('kolhoz_journal', $e->getMessage()); }
        self::assertSame('123', $db->query('SELECT id FROM kolhoz_journal')->fetch_row()[0]);
        self::assertSame(0, (int)$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='udob'")->fetch_row()[0]);
    }

    public function testExistingNonUtf8JournalIsRejected(): void
    {
        $db = self::db();
        $db->query('ALTER TABLE kolhoz_journal MODIFY works TEXT CHARACTER SET latin1 NOT NULL');
        try { $this->migrate(); self::fail('Журнал без поддержки emoji должен вызвать отказ'); }
        catch (RuntimeException $e) { self::assertStringContainsString('kolhoz_journal.works', $e->getMessage()); }
        self::assertSame('latin1', $db->query("SELECT CHARACTER_SET_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_journal' AND COLUMN_NAME='works'")->fetch_row()[0]);
    }

}
