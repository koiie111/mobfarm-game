<?php
// SEC-02: совместимость MD5, современные хеши и смена стоимости хеширования.

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../inc/lib/auth.php';

final class AuthHashTest extends TestCase
{
    public function testLegacyHash(): void
    {
        $this->assertTrue(auth_verify(['password' => md5('test')], 'test'));
        $this->assertFalse(auth_verify(['password' => md5('test')], 'wrong'));
        $this->assertTrue(auth_needs_rehash(md5('test')));
    }

    public function testModernHash(): void
    {
        $hash = auth_hash('secret123');
        $this->assertTrue(auth_verify(['password' => $hash], 'secret123'));
        $this->assertFalse(auth_verify(['password' => $hash], 'wrong'));
        $this->assertFalse(auth_needs_rehash($hash));
        $this->assertNotSame($hash, auth_hash('secret123'));
    }

    public function testInvalidHash(): void
    {
        foreach (['', 'invalid', '$invalid', null, []] as $hash) {
            $this->assertFalse(auth_verify(['password' => $hash], 'test'));
        }
    }

    public function testLongUnicodePasswordsAreNotTruncated(): void
    {
        $plain = str_repeat('界', 24) . '123456'; // 30 символов, 78 байт.
        $hash = auth_hash($plain);
        $this->assertTrue(auth_verify(['password' => $hash], $plain));
        $this->assertFalse(auth_verify(['password' => $hash], str_repeat('界', 24) . '654321'));
        $this->assertFalse(auth_needs_rehash($hash));
    }

    public function testOldCostNeedsRehash(): void
    {
        $hash = password_hash('test', PASSWORD_BCRYPT, ['cost' => 4]);
        $this->assertTrue(auth_needs_rehash($hash));
        $this->assertTrue(auth_verify(['password' => $hash], 'test'));
    }
}
