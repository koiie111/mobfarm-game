<?php
// Характеризация входа и выхода (текущее поведение, до SEC-02/03/04).

final class AuthTest extends HttpTestCase
{
    public function testGuestSeesLoginForm(): void
    {
        $r = $this->get('/');
        $this->assertSame(200, $r['code']);
        $this->assertStringContainsString('name="nick"', $r['body']);
    }

    public function testLoginWithValidPassword(): void
    {
        $r = $this->loginAs('t_mid');
        $this->assertSame(200, $r['code']);
        $this->assertStringContainsString('myfarm', $r['url']);
        $this->assertStringNotContainsString('name="password"', $r['body']);
    }

    public function testLoginWithWrongPasswordIsRejected(): void
    {
        $r = $this->loginAs('t_mid', 'wrong');
        $this->assertStringContainsString('Неверный ник или пароль', $r['body']);
        $this->assertStringContainsString('name="nick"', $r['body']);
    }

    public function testLoginWithUnknownNickIsRejected(): void
    {
        $r = $this->loginAs("no_such'user");
        $this->assertStringContainsString('Неверный ник или пароль', $r['body']);
    }

    public function testLogout(): void
    {
        $this->loginAs('t_mid');
        $mdp = $this->csrfToken();
        $this->get('?outlogin=' . $mdp);
        $r = $this->get('?myfarm');
        $this->assertStringContainsString('name="nick"', $r['body'], 'после выхода должна показываться форма входа');
    }

    public function testLogoutWithWrongTokenKeepsSession(): void
    {
        $this->loginAs('t_mid');
        $this->assertSame(403, $this->get('?outlogin=bad')['code']);
        $this->assertSame(403, $this->get('?outlogin%5B%5D=bad')['code']);
        $r = $this->get('?myfarm');
        $this->assertStringNotContainsString('name="password"', $r['body']);
    }
}
