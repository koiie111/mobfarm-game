<?php
// Cookie сессии: HttpOnly и SameSite=Lax (SEC-05.01).

final class SessionCookieTest extends HttpTestCase
{
    public function testSessionCookieHasSameSiteLaxAndHttpOnly(): void
    {
        $ch = curl_init(TEST_BASE . '/');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true]);
        $raw = (string) curl_exec($ch);
        $this->assertMatchesRegularExpression('/^Set-Cookie: SessionMid=[^;]+;.*SameSite=Lax/mi', $raw);
        $this->assertMatchesRegularExpression('/^Set-Cookie: SessionMid=[^;]+;.*HttpOnly/mi', $raw);
    }

    public function testLoginRotatesSessionIdentifier(): void
    {
        $initial = $this->get('/', false);
        self::assertSame(1, preg_match('/^Set-Cookie: SessionMid=([^;]+)/mi', $initial['headers'], $before));
        $login = $this->loginAs('t_mid');
        self::assertSame(1, preg_match('/^Set-Cookie: SessionMid=([^;]+)/mi', $login['headers'], $after));
        self::assertNotSame($before[1], $after[1]);
    }

    public function testLogoutExpiresSessionCookieAndRevokesLogin(): void
    {
        $this->loginAs('t_mid');
        $out = $this->get('?out');
        $this->assertSame(1, preg_match('/href=\'\?outlogin=([0-9a-f]{64})\'/i', $out['body'], $m));
        $logout = $this->get('?outlogin=' . $m[1]);
        $this->assertStringContainsString('SessionMid=deleted', $logout['headers']);
        $this->assertStringNotContainsString('autologin=', $logout['headers']);
        $this->assertStringContainsString('name="password"', $this->get('?myfarm')['body']);
    }
}
