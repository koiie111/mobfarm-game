<?php
// Модульные тесты inc/lib/csrf.php (SEC-05.01): без HTTP и БД.

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../inc/lib/csrf.php';

final class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testTokenIsStableAndRandom(): void
    {
        $t = csrf_token();
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $t);
        $this->assertSame($t, csrf_token());
        $_SESSION = [];
        $this->assertNotSame($t, csrf_token());
    }

    public function testFieldAndQuery(): void
    {
        $t = csrf_token();
        $this->assertSame('<input type="hidden" name="t" value="' . $t . '">', csrf_field());
        $this->assertSame('&t=' . $t, csrf_q());
    }

    public function testValid(): void
    {
        $t = csrf_token();
        $this->assertTrue(csrf_valid($t));
    }

    public function testInvalid(): void
    {
        $this->assertFalse(csrf_valid(null), 'нет токена в сессии');
        $t = csrf_token();
        $this->assertFalse(csrf_valid(null));
        $this->assertFalse(csrf_valid(''));
        $this->assertFalse(csrf_valid(['x']));
        $this->assertFalse(csrf_valid($t . 'x'));
        $this->assertFalse(csrf_valid(strrev($t)));
    }

    public function testCorruptedSessionTokenIsReplaced(): void
    {
        $_SESSION['csrf_token'] = ['bad'];
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', csrf_token());
    }
}
