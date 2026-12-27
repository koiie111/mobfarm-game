<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
require_once __DIR__.'/../../inc/lib/level_progress.php';
final class LevelProgressTest extends TestCase
{
    public function testBoundsAndPrecision(): void
    {
        self::assertSame('0.0000000000', level_progress('1','0'));
        self::assertSame('0.0000000000', level_progress('-1','5'));
        self::assertSame('100.0000000000', level_progress('6','5'));
        self::assertSame('33.3333333333', level_progress('1','3'));
        self::assertSame('66.6666666667', level_progress('2','3'));
        self::assertSame('50.0000000000', level_progress('9007199254740993','18014398509481986'));
    }
}
