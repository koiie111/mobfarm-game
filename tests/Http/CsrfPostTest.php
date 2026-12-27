<?php
// SEC-05.02: все POST-запросы требуют токен CSRF; формы его содержат.

final class CsrfPostTest extends HttpTestCase
{
    public function testLoginWithoutTokenIsRejected(): void
    {
        $r = $this->postRaw('?ok', ['nick' => 't_mid', 'password' => 'test']);
        $this->assertSame(403, $r['code']);
        $this->assertStringContainsString('токен', $r['body']);
        $this->assertStringNotContainsString('myfarm', $r['body'], 'вход не должен состояться');
    }

    public function testLoginWithWrongTokenIsRejected(): void
    {
        $r = $this->postRaw('?ok', ['nick' => 't_mid', 'password' => 'test', 't' => str_repeat('0', 64)]);
        $this->assertSame(403, $r['code']);
    }

    public function testLoginFormHasToken(): void
    {
        $r = $this->get('/');
        $this->assertMatchesRegularExpression('/<form[^>]*method="post"[^>]*>\s*<input type="hidden" name="t" value="[0-9a-f]{64}">/', $r['body']);
    }

    public function testPostWithTokenWorksAndStateChangeNeedsToken(): void
    {
        $this->loginAs('t_novice');
        $before = $this->dbValue('SELECT `money` FROM `kolhoz_user` WHERE `nick` = ?', ['t_novice']);
        $r = $this->postRaw('?settings', ['x' => '1']);
        $this->assertSame(403, $r['code']);
        $this->assertSame($before, $this->dbValue('SELECT `money` FROM `kolhoz_user` WHERE `nick` = ?', ['t_novice']));
        $this->assertSame(200, $this->post('?settings', ['x' => '1'])['code']);
    }

    public function testGetDoesNotNeedToken(): void
    {
        $this->loginAs('t_mid');
        $this->assertSame(200, $this->get('?myfarm')['code']);
    }
}
