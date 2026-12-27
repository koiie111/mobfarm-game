<?php

use PHPUnit\Framework\TestCase;

final class PassgenCompatibilityTest extends TestCase
{
    public function testPassgenRunsWithoutDeprecations(): void
    {
        $errors=[];
        set_error_handler(static function (int $severity, string $message) use (&$errors): bool {
            if (($severity & E_DEPRECATED) !== 0) $errors[]=$message;
            return true;
        }, E_DEPRECATED);
        try {
            require_once __DIR__ . '/../../inc/functions.php';
            $value=passgen(8, 3);
        } finally {
            restore_error_handler();
        }
        $this->assertSame([], $errors);
        $this->assertIsString($value);
        $this->assertSame(8, strlen($value));
        $this->assertMatchesRegularExpression('/\A[a-zA-Z0-9]{8}\z/', $value);
    }
}
