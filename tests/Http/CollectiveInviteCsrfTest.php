<?php

final class CollectiveInviteCsrfTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_novice');
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user = 2');
        $this->dbExec('DELETE FROM kolhoz_collective_invite WHERE id_user = 2');
        $this->dbExec('INSERT INTO kolhoz_collective_invite (id_user,id_collective,id_who) VALUES (2,1,3)');
    }

    public function testAcceptAndRefuseRequireCsrfWithoutChangingData(): void
    {
        foreach (['yes', 'no'] as $action) {
            $this->assertSame(403, $this->get('?settings&invite_collective=' . $action, false)['code']);
            $this->assertSame(403, $this->get('?settings&invite_collective=' . $action . '&t=wrong', false)['code']);
            $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_invite WHERE id_user = 2'));
            $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_user WHERE id_user = 2'));
        }
    }

    public function testRefuseWithTokenRemovesInvitation(): void
    {
        $token=$this->csrfToken();
        $page=$this->get('?settings', false);
        $this->assertStringContainsString('?myfarm&invite_collective=yes&t=' . $token, $page['body']);
        $this->assertStringContainsString('?myfarm&invite_collective=no&t=' . $token, $page['body']);
        $this->get('?settings&invite_collective=no&t=' . $token, false);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_invite WHERE id_user = 2'));
    }
}
