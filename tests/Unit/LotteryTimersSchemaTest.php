<?php

final class LotteryTimersSchemaTest extends HttpTestCase
{
    protected function setUp(): void { self::resetDb(); }
    private function migrate(): void { (require __DIR__ . '/../../migrations/0030_lottery_timers.php')(self::db()); }

    public function testFreshAndRepeatedMigrationPreserveValues(): void
    {
        $db = self::db();
        $db->query('ALTER TABLE kolhoz_user DROP COLUMN time_shmel_lottery, DROP COLUMN scarecrow_time_lottery, DROP COLUMN lot_time2');
        $before = $db->query('SELECT money,rubies,rating FROM kolhoz_user WHERE id=3')->fetch_row();
        $this->migrate();
        self::assertSame(['0','0','0'], $db->query('SELECT time_shmel_lottery,scarecrow_time_lottery,lot_time2 FROM kolhoz_user WHERE id=3')->fetch_row());
        self::assertSame($before, $db->query('SELECT money,rubies,rating FROM kolhoz_user WHERE id=3')->fetch_row());
        $values=['18446744073709551615','9223372036854775808','2147483648'];
        $stmt=$db->prepare('UPDATE kolhoz_user SET time_shmel_lottery=?,scarecrow_time_lottery=?,lot_time2=? WHERE id=3');
        $stmt->bind_param('sss', $values[0], $values[1], $values[2]); $stmt->execute();
        $this->migrate(); $this->migrate();
        self::assertSame($values, $db->query('SELECT time_shmel_lottery,scarecrow_time_lottery,lot_time2 FROM kolhoz_user WHERE id=3')->fetch_row());
    }

    public function testExistingCompatibleTimerIsPreservedWhileMissingAreAdded(): void
    {
        $db=self::db();
        self::assertTrue($db->query('ALTER TABLE kolhoz_user DROP COLUMN scarecrow_time_lottery, DROP COLUMN lot_time2'));
        self::assertTrue($db->query('UPDATE kolhoz_user SET time_shmel_lottery=2147483648 WHERE id=3'));
        $this->migrate();
        self::assertSame(['2147483648','0','0'], $db->query('SELECT time_shmel_lottery,scarecrow_time_lottery,lot_time2 FROM kolhoz_user WHERE id=3')->fetch_row());
    }

    public function testIncompatibleExistingValueRejectsBeforeAnyAlter(): void
    {
        $db=self::db();
        self::assertTrue($db->query("ALTER TABLE kolhoz_user DROP COLUMN scarecrow_time_lottery, DROP COLUMN lot_time2, MODIFY time_shmel_lottery VARCHAR(50) CHARACTER SET ascii NOT NULL DEFAULT '0'"));
        $value='18446744073709551616';
        $stmt=$db->prepare('UPDATE kolhoz_user SET time_shmel_lottery=? WHERE id=3');
        $stmt->bind_param('s', $value); $stmt->execute();
        $error = null;
        try { $this->migrate(); } catch (RuntimeException $e) { $error = $e; }
        self::assertInstanceOf(RuntimeException::class, $error);
        self::assertStringContainsString('time_shmel_lottery', $error->getMessage());
        self::assertSame($value, $db->query('SELECT time_shmel_lottery FROM kolhoz_user WHERE id=3')->fetch_row()[0]);
        self::assertSame(0, (int)$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME IN ('scarecrow_time_lottery','lot_time2')")->fetch_row()[0]);
    }
}
