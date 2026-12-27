<?php

final class BonusDayCalendarTest extends PHPUnit\Framework\TestCase
{
    public function testMidnightInGameTimezone(): void
    {
        $before = new DateTimeImmutable('2026-12-27 23:59:59', new DateTimeZone('Europe/Moscow'));
        $after = $before->modify('+1 second');
        self::assertSame('Sun', test_bonus_day(true, $before));
        self::assertSame('Mon', test_bonus_day(false, $before));
        self::assertSame('Mon', test_bonus_day(true, $after));
        self::assertSame('Tue', test_bonus_day(false, $after));
    }
}
