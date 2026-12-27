<?php
// SEC-03: восстановление пароля по одноразовой ссылке. Письма dev-окружения лежат в tests/var/mail.

final class PasswordResetTest extends HttpTestCase
{
    private const MAIL_DIR = __DIR__ . '/../var/mail';

    protected function setUp(): void
    {
        self::resetDb();
        $this->extraHeaders = [];
        foreach (glob(self::MAIL_DIR . '/*.eml') ?: [] as $f) {
            unlink($f);
        }
    }

    /** @return string[] тексты писем в порядке отправки */
    private function mails(): array
    {
        $files = glob(self::MAIL_DIR . '/*.eml') ?: [];
        sort($files);
        return array_map('file_get_contents', $files);
    }

    private function requestReset(string $nick = 't_mid', string $email = 't_mid@example.test'): array
    {
        return $this->post('?pass', ['nick' => $nick, 'email' => $email]);
    }

    /** Токен из ссылки в последнем письме. */
    private function tokenFromMail(): string
    {
        $mails = $this->mails();
        $this->assertNotEmpty($mails, 'письмо не отправлено');
        $this->assertSame(1, preg_match('#/\?pass&reset=([a-f0-9]{64})#', html_entity_decode(end($mails), ENT_QUOTES, 'UTF-8'), $m));
        return $m[1];
    }

    public function testFullCycleChangesPasswordAndTokenIsStoredHashed(): void
    {
        $this->requestReset();
        $token = $this->tokenFromMail();
        $this->assertSame(hash('sha256', $token), $this->dbValue('SELECT token_hash FROM kolhoz_password_reset'));
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_password_reset WHERE token_hash = ?', [$token]));

        $r = $this->get('?pass&reset=' . $token);
        $this->assertStringContainsString('name="password2"', $r['body']);
        $r = $this->post('?pass', ['reset' => $token, 'password' => 'brandnew77', 'password2' => 'brandnew77']);
        $this->assertStringContainsString('Пароль изменён', $r['body']);
        $this->assertTrue(password_verify('brandnew77', $this->user('t_mid')['password']));

        $this->assertStringContainsString('Неверный ник или пароль', $this->loginAs('t_mid', 'test')['body']);
        $this->assertStringContainsString('myfarm', $this->loginAs('t_mid', 'brandnew77')['url']);
    }

    public function testTokenCannotBeUsedTwice(): void
    {
        $this->requestReset();
        $token = $this->tokenFromMail();
        $this->post('?pass', ['reset' => $token, 'password' => 'firstpass1', 'password2' => 'firstpass1']);
        $r = $this->post('?pass', ['reset' => $token, 'password' => 'secondpass2', 'password2' => 'secondpass2']);
        $this->assertStringContainsString('недействительна', $r['body']);
        $this->assertTrue(password_verify('firstpass1', $this->user('t_mid')['password']));
        $this->assertStringContainsString('недействительна', $this->get('?pass&reset=' . $token)['body']);
    }

    public function testExpiredAndUnknownTokensAreRejected(): void
    {
        $before = $this->user('t_mid')['password'];
        $this->requestReset();
        $token = $this->tokenFromMail();
        self::db()->query('UPDATE kolhoz_password_reset SET expires = ' . (time() - 1));
        $r = $this->post('?pass', ['reset' => $token, 'password' => 'latepass99', 'password2' => 'latepass99']);
        $this->assertStringContainsString('недействительна', $r['body']);
        $r = $this->post('?pass', ['reset' => str_repeat('a', 64), 'password' => 'latepass99', 'password2' => 'latepass99']);
        $this->assertStringContainsString('недействительна', $r['body']);
        $this->assertSame($before, $this->user('t_mid')['password']);
    }

    public function testResetWithoutCsrfTokenIsForbiddenAndDoesNotChangePassword(): void
    {
        $this->requestReset();
        $token = $this->tokenFromMail();
        $before = $this->user('t_mid')['password'];
        $r = $this->postRaw('?pass', ['reset' => $token, 'password' => 'nocsrf123', 'password2' => 'nocsrf123'], false);
        $this->assertSame(403, $r['code']);
        $this->assertSame($before, $this->user('t_mid')['password']);
    }

    public function testShortOrMismatchedPasswordKeepsTokenUsable(): void
    {
        $this->requestReset();
        $token = $this->tokenFromMail();
        $r = $this->post('?pass', ['reset' => $token, 'password' => 'abc', 'password2' => 'abc']);
        $this->assertStringContainsString('не может быть короче', $r['body']);
        $r = $this->post('?pass', ['reset' => $token, 'password' => 'abcdef1', 'password2' => 'abcdef2']);
        $this->assertStringContainsString('не совпадают', $r['body']);
        $this->assertSame(0, (int)$this->dbValue('SELECT used FROM kolhoz_password_reset'));
        $this->assertSame(md5('test'), $this->user('t_mid')['password']);
    }

    public function testResponseIsIdenticalForExistingAndUnknownAccount(): void
    {
        $ok = $this->requestReset();
        $this->assertCount(1, $this->mails());
        $bad = $this->requestReset('no_such_user', 'nobody@example.test');
        $wrongEmail = $this->requestReset('t_mid', 'other@example.test');
        $strip = static fn(string $b): string => preg_replace('/value="[0-9a-f]{64}"/', '', $b);
        $this->assertSame($strip($ok['body']), $strip($bad['body']));
        $this->assertSame($strip($ok['body']), $strip($wrongEmail['body']));
        $this->assertCount(1, $this->mails(), 'письмо уходит только при совпадении ника и Email');
    }

    public function testHostHeaderDoesNotChangeLinkInMail(): void
    {
        $this->extraHeaders = ['Host: evil.example'];
        $this->requestReset();
        $mail = $this->mails()[0];
        $this->assertStringNotContainsString('evil.example', $mail);
        $this->assertStringContainsString('http://localhost:8089/?pass&amp;reset=', $mail);
    }

    public function testRequestsAreLimitedToThreePerHour(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->requestReset();
        }
        $this->assertCount(3, $this->mails());
        $this->assertSame(3, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_password_reset'));
    }

    public function testSuccessfulResetRemovesOtherTokensOfUser(): void
    {
        $this->requestReset();
        $this->requestReset();
        $mails = $this->mails();
        $this->assertCount(2, $mails);
        preg_match('#reset=([a-f0-9]{64})#', $mails[0], $m);
        $this->post('?pass', ['reset' => $m[1], 'password' => 'brandnew77', 'password2' => 'brandnew77']);
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_password_reset'));
        $this->assertSame(1, (int)$this->dbValue('SELECT used FROM kolhoz_password_reset'));
    }

    public function testSqlInInputIsHarmless(): void
    {
        $r = $this->requestReset("' OR '1'='1", "' OR '1'='1");
        $this->assertSame([], $this->mails());
        $this->assertStringContainsString('Если ник и Email совпадают', $r['body']);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_password_reset'));
    }
}
