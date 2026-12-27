<?php
// SEC-04: ограничение попыток входа хранится в БД и не зависит от сессии.

final class LoginThrottleTest extends HttpTestCase
{
    private const BLOCKED = 'Слишком много попыток входа';

    protected function setUp(): void
    {
        self::resetDb();
    }

    /** Неудачная попытка с чистой сессией (cookie сброшены). */
    private function failFreshSession(string $nick): array
    {
        $this->newSession();
        return $this->loginAs($nick, 'wrong');
    }

    public function testSixFailuresBlockEvenWithFreshSessionAndCorrectPassword(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $r = $this->failFreshSession('t_mid');
            $this->assertStringContainsString('Неверный ник или пароль', $r['body']);
        }
        $this->newSession();
        $r = $this->loginAs('t_mid', 'test');
        $this->assertStringContainsString(self::BLOCKED, $r['body']);
        $this->assertStringNotContainsString('myfarm', $r['url']);
        $this->assertSame(5, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_login_attempts'), 'заблокированная попытка не считается');
    }

    public function testNickLimitIsPerNickAndCaseInsensitive(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->failFreshSession($i % 2 ? 'T_MID' : 't_mid');
        }
        $this->newSession();
        $this->assertStringContainsString(self::BLOCKED, $this->loginAs('T_Mid', 'test')['body']);
        // другой ник с того же IP ещё входит
        $this->newSession();
        $this->assertStringContainsString('myfarm', $this->loginAs('t_rich', 'test')['url']);
    }

    public function testIpLimitBlocksOtherNicks(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->failFreshSession("nobody$i");
        }
        $this->newSession();
        $r = $this->loginAs('t_mid', 'test');
        $this->assertStringContainsString(self::BLOCKED, $r['body']);
    }

    public function testBlockExpiresAfterWindow(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->failFreshSession('t_mid');
        }
        $this->dbExec('UPDATE kolhoz_login_attempts SET time = time - 700');
        $this->newSession();
        $this->assertStringContainsString('myfarm', $this->loginAs('t_mid', 'test')['url']);
    }

    public function testSuccessfulLoginClearsNickFailures(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->failFreshSession('t_mid');
        }
        $this->newSession();
        $this->assertStringContainsString('myfarm', $this->loginAs('t_mid', 'test')['url']);
        $this->assertSame(0, (int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_login_attempts WHERE nick = 't_mid'"));
        for ($i = 0; $i < 4; $i++) {
            $this->failFreshSession('t_mid');
        }
        $this->newSession();
        $this->assertStringContainsString('myfarm', $this->loginAs('t_mid', 'test')['url']);
    }

    public function testOldAttemptsAreRemoved(): void
    {
        $this->failFreshSession('t_mid');
        $this->dbExec('UPDATE kolhoz_login_attempts SET time = time - 100000');
        $this->failFreshSession('t_mid');
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_login_attempts'));
    }
}
