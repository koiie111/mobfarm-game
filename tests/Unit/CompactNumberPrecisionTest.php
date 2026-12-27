<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../inc/functions.php';

final class CompactNumberPrecisionTest extends TestCase
{
    public function testDecimalAndIntegerInputsRetainPrecision(): void
    {
        self::assertSame('9007199254740993.125', normal_number('9007199254740993.125000'));
        self::assertSame('9007199254740993', normal_number(9007199254740993));
        self::assertSame('12.75', rating('12.750000'));
        self::assertSame(999, rating(999));
        $first = '9007199254740993000000000000000000';
        $second = '9007199254740993010000000000000000';
        self::assertSame((float)$first, (float)$second);
        self::assertSame('9007199254740993e', rating($first));
        self::assertSame('9007199254740993.01e', rating($second));
    }

    public function testSuffixBoundariesAndDecimalRounding(): void
    {
        foreach ([1000 => 'k', 1000000 => 'm', 1000000000 => 'g', 1000000000000 => 't', 1000000000000000 => 'p', 1000000000000000000 => 'e'] as $number => $suffix) {
            self::assertSame('1' . $suffix, rating($number));
        }
        self::assertSame('1.23k', rating('1234.999999'));
        self::assertSame('1.24k', rating('1235'));
        self::assertSame('1000k', rating('999999'));
        self::assertSame('-1.24k', rating('-1235'));
        self::assertSame('-0.5', rating('-0.500000'));
    }

    public function testFloatStillUsesLegacyRounding(): void
    {
        self::assertSame('1000', normal_number(999.5));
        self::assertSame('1k', rating(999.5));
        self::assertSame(13, rating(12.5));
    }
}
