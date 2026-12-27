<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../inc/functions.php';

final class PassgenRandomTest extends TestCase
{
    public function testCacheBusterAlphabetAndLength(): void
    {
        foreach ([1 => '/^[0-9]{32}$/D', 2 => '/^[0-9a-z]{32}$/D', 3 => '/^[0-9a-zA-Z]{32}$/D'] as $types => $pattern) {
            for ($i=0; $i<10; $i++) self::assertMatchesRegularExpression($pattern, passgen(32, $types));
        }
        self::assertSame('', passgen(0));
        self::assertSame(8, strlen(passgen()));
    }

    public function testItDoesNotReseedGlobalMtGenerator(): void
    {
        mt_srand(12345);
        $expectedFirst = mt_rand();
        $expectedSecond = mt_rand();

        mt_srand(12345);
        self::assertSame($expectedFirst, mt_rand());
        passgen();
        self::assertSame($expectedSecond, mt_rand());
    }

    public function testInvalidTypeRangeStillFails(): void
    {
        $this->expectException(ValueError::class);
        passgen(1, 0);
    }
}
