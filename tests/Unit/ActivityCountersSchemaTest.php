<?php

final class ActivityCountersSchemaTest extends HttpTestCase
{
    protected function setUp(): void { self::resetDb(); }
    private function migrate(): void { (require __DIR__ . '/../../migrations/0028_activity_counters.php')(self::db()); }

    public function testFreshAndRepeatPreserveExactValues(): void
    {
        $db = self::db();
        $db->query('ALTER TABLE kolhoz_user DROP COLUMN day_rating, DROP COLUMN forumpost');
        $before = $db->query('SELECT money FROM kolhoz_user WHERE id=3')->fetch_row()[0];
        $this->migrate();
        self::assertSame(['0.000000', '0'], $db->query('SELECT day_rating,forumpost FROM kolhoz_user WHERE id=3')->fetch_row());
        self::assertSame($before, $db->query('SELECT money FROM kolhoz_user WHERE id=3')->fetch_row()[0]);
        $day = str_repeat('9', 59) . '.123456';
        $forum = str_repeat('9', 65);
        $stmt = $db->prepare('UPDATE kolhoz_user SET day_rating=?,forumpost=? WHERE id=3');
        $stmt->bind_param('ss', $day, $forum); $stmt->execute();
        $this->migrate(); $this->migrate();
        self::assertSame([$day, $forum], $db->query('SELECT day_rating,forumpost FROM kolhoz_user WHERE id=3')->fetch_row());
    }

    public function testIncompatibleOverflowRefusesBeforeAnyAlter(): void
    {
        $db = self::db();
        $db->query('ALTER TABLE kolhoz_user DROP COLUMN forumpost, MODIFY day_rating VARCHAR(100) NOT NULL DEFAULT "0"');
        $value = str_repeat('9', 70) . '.123456';
        $stmt = $db->prepare('UPDATE kolhoz_user SET day_rating=? WHERE id=3');
        $stmt->bind_param('s', $value); $stmt->execute();
        try { $this->migrate(); self::fail('Несовместимый тип должен вызвать отказ'); }
        catch (RuntimeException $e) { self::assertStringContainsString('day_rating', $e->getMessage()); }
        self::assertSame($value, $db->query('SELECT day_rating FROM kolhoz_user WHERE id=3')->fetch_row()[0]);
        self::assertSame(0, (int)$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='forumpost'")->fetch_row()[0]);
    }
}
