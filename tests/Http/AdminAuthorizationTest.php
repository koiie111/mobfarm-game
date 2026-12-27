<?php

// SEC-08.01: административные маршруты требуют оба признака роли.
final class AdminAuthorizationTest extends HttpTestCase
{
    public function testOrdinaryPlayerCannotOpenAdminRoutes(): void
    {
        $this->loginAs('t_mid');
        foreach (['?admin=users', '?admin_mod=1', '?mail_al'] as $path) {
            $this->assertSame(403, $this->get($path, false)['code'], $path);
        }
    }

    public function testBothAdminFlagsAreRequired(): void
    {
        $this->setUser('t_rich', ['status' => 3, 'dostup' => 0]);
        $this->loginAs('t_rich');
        $this->assertSame(403, $this->get('?admin=users', false)['code']);
        $this->newSession();

        $this->setUser('t_mid', ['status' => 0, 'dostup' => 1]);
        $this->loginAs('t_mid');
        $this->assertSame(403, $this->get('?admin_mod=1', false)['code']);
        $this->assertSame(403, $this->get('?mail_al', false)['code']);
    }

    public function testUnknownAndArrayAdminKeysUseSafeFallback(): void
    {
        $this->loginAs('t_admin');
        foreach (['?admin=..%2Fconfig.local', '?admin%5B%5D=users'] as $path) {
            $response = $this->get($path, false);
            self::assertSame(200, $response['code'], $path);
            self::assertStringNotContainsString('Fatal error', $response['body'], $path);
        }
    }

    public function testAdminCanOpenRoutes(): void
    {
        $this->loginAs('t_admin');
        foreach (['?admin=users', '?admin_mod=1', '?mail_al'] as $path) {
            $this->assertNotSame(403, $this->get($path, false)['code'], $path);
        }
    }
}
