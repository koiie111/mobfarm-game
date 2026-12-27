<?php

final class CollectiveInviteAtomicTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_novice');
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user = 2');
        $this->dbExec('DELETE FROM kolhoz_collective_invite WHERE id_user = 2');
        $this->dbExec('DELETE FROM kolhoz_collective_history WHERE id_user = 2');
        $this->dbExec('INSERT INTO kolhoz_collective_invite (id_user,id_collective,id_who) VALUES (2,1,3)');
    }

    public function testRepeatAcceptAddsOnlyOneMembershipAndHistory(): void
    {
        $url='?settings&invite_collective=yes&t=' . $this->csrfToken();
        $this->get($url, false);
        $this->get($url, false);
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_user WHERE id_user = 2 AND id_collective = 1'));
        $this->assertSame(1, (int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_collective_history WHERE id_user = 2 AND type = 'in'"));
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_invite WHERE id_user = 2'));
    }

    public function testExistingMembershipLeavesInvitationAndHistoryUntouched(): void
    {
        $this->dbExec('INSERT INTO kolhoz_collective_user (id_user,id_collective,status) VALUES (2,1,7)');
        $this->get('?settings&invite_collective=yes&t=' . $this->csrfToken(), false);
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_user WHERE id_user = 2'));
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_invite WHERE id_user = 2'));
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_history WHERE id_user = 2'));
    }

    public function testHistoryFailureRollsBackMembershipAndInvitation(): void
    {
        $this->assertTrue(self::db()->query('ALTER TABLE kolhoz_collective_history DROP COLUMN dei'));
        try {
            $this->get('?settings&invite_collective=yes&t=' . $this->csrfToken(), false);
            $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_user WHERE id_user = 2'));
            $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_invite WHERE id_user = 2'));
        } finally {
            self::db()->query("ALTER TABLE kolhoz_collective_history ADD COLUMN dei ENUM('who','user') DEFAULT 'user'");
        }
    }
}
