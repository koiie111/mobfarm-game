<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../inc/functions.php';

final class Utf8TextTest extends TestCase
{
    public function testCharacterLengthAndLegacyPasswordPolicy(): void
    {
        self::assertSame(16, strlen2(str_repeat('ё', 16)));
        self::assertSame(3, strlen2('Ёж🌻'));
        self::assertSame(3, password_legacy_length('ёж'));
        self::assertSame(5, password_legacy_length('ж🌻'));
    }

    public function testProfanityCaseAndPlainText(): void
    {
        self::assertSame('Мат и Мат', antimat('СУКА и сУкА'));
        self::assertSame('Привет, Ёж 🌻', antimat('Привет, Ёж 🌻'));
    }

    public function testAntispamHandlesCyrillicUrlAndPreservesOrdinaryText(): void
    {
        self::assertSame('Привет  друг', antispam('Привет https://пример.рф/тест друг'));
        self::assertSame('Текст с точкой. Привет!', antispam('Текст с точкой. Привет!'));
    }
}
