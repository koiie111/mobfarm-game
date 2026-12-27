<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
require_once __DIR__.'/../../inc/lib/income_preview.php';
final class IncomePreviewFormatTest extends TestCase
{
    public function testDecimalOutput(): void
    {
        self::assertSame('9007199254740991', income_preview_format(9007199254740991));
        self::assertSame('9007199254740993', income_preview_format(9007199254740993));
        self::assertSame('1.25', income_preview_format(1.25));
        self::assertSame('0', income_preview_format(0));
    }
}
