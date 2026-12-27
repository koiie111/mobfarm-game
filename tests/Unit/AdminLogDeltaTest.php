<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../../inc/lib/admin_log_delta.php';

final class AdminLogDeltaTest extends TestCase
{
    public function testExactSignedDifferences(): void
    {
        self::assertSame('0.000001', admin_log_delta('9007199254740993.123456', '9007199254740993.123457'));
        self::assertSame('-9007199254740993.5', admin_log_delta('9007199254740993.5', '0'));
        self::assertSame('3.5', admin_log_delta('-1.25', '2.25'));
        self::assertSame('-3.5', admin_log_delta('1.25', '-2.25'));
        self::assertSame('0', admin_log_delta('-2', '-2.0'));
        self::assertNull(admin_log_delta('invalid', '2'));
    }
}
