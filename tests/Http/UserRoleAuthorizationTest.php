<?php

// SEC-08.03.02: управление глобальными ролями требует оба признака администратора.
final class UserRoleAuthorizationTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
    }

    public function testStatusAloneCannotChangeAnotherUsersGlobalRole(): void
    {
        $this->setUser('t_mid', ['status' => 3, 'dostup' => 0]);
        $this->loginAs('t_mid');
        $target = (int)$this->user('t_novice')['id'];

        $this->get('?user=' . $target . '&status=2&t=' . $this->csrfToken());
        $this->assertSame(0, (int)$this->user('t_novice')['status']);
    }

    public function testFullAdminCanChangeGlobalRoleWithoutFixedId(): void
    {
        $this->setUser('t_mid', ['status' => 3, 'dostup' => 1]);
        $this->loginAs('t_mid');
        $target = (int)$this->user('t_novice')['id'];

        $this->get('?user=' . $target . '&status=2&t=' . $this->csrfToken());
        $this->assertSame(2, (int)$this->user('t_novice')['status']);
        $this->get('?user=' . $target . '&adm=1&t=' . $this->csrfToken());
        $this->assertSame(1, (int)$this->user('t_novice')['dostup']);
    }

    public function testAdminAccessAcceptsOnlyZeroOrOne(): void
    {
        $this->setUser('t_mid', ['status' => 3, 'dostup' => 1]);
        $this->loginAs('t_mid');
        $target = (int)$this->user('t_novice')['id'];

        $this->get('?user=' . $target . '&adm=7&dostup=1&t=' . $this->csrfToken());
        $this->assertSame(0, (int)$this->user('t_novice')['dostup']);
    }
}
