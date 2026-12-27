<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../../inc/functions.php';

final class ResourceDisplayPrecisionTest extends TestCase
{
    public function testExactGroupingOfDecimalResources(): void
    {
        self::assertSame("9'007'199'254'740'993.125", razdelen('9007199254740993.125000'));
        self::assertSame("-1'000'000'000'000'000'000.000001", razdelen('-1000000000000000000.000001'));
        self::assertSame("1'000", razdelen('1000.000000'));
        self::assertSame('0.5', razdelen('0.500000'));
        self::assertSame("1'234", razdelen(1234));
        $large=str_repeat('9',59).'.999999';
        $grouped='99'.str_repeat("'999",19).'.999999';
        self::assertSame($grouped, razdelen($large));
        self::assertSame("1'000'000'000'000'000'000", razdelen('1e18'));
    }
}
