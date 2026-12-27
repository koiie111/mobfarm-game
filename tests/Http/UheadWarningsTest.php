<?php

final class UheadWarningsTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_novice');
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user = 2');
        $this->dbExec('DELETE FROM kolhoz_collective_invite WHERE id_user = 2');
    }

    public function testInvitationWithMissingCollectiveCannotCreateMembership(): void
    {
        $this->dbExec('INSERT INTO kolhoz_collective_invite (id_user,id_collective,id_who) VALUES (2,999999,3)');
        $response = $this->get('?settings&invite_collective=yes&t=' . $this->csrfToken(), false);
        $this->assertSame(200, $response['code']);
        $this->assertStringContainsString('Колхоз больше не существует', $response['body']);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_user WHERE id_user = 2'));
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_invite WHERE id_user = 2'));
    }

    public function testInvitationKeepsExistingCollectiveWhenAuthorIsDeleted(): void
    {
        $this->dbExec('INSERT INTO kolhoz_collective_invite (id_user,id_collective,id_who) VALUES (2,1,999999)');
        $response = $this->get('?settings', false);
        $this->assertSame(200, $response['code']);
        $this->assertStringContainsString('Удалённый игрок', $response['body']);
        $this->assertStringContainsString('?collective=1', $response['body']);
        $this->assertStringNotContainsString('?user=999999', $response['body']);
    }
    public function testAnnouncementKeepsTextWhenAuthorIsDeleted(): void
    {
        $this->dbExec("INSERT INTO obyv (name, opis, id_user, ssylka, dostup) VALUES ('Новость', 'Текст новости', '999999', '', '1')");
        $this->dbExec('UPDATE kolhoz_user SET read_obyv = 0 WHERE id = 2');
        $response = $this->get('?settings', false);
        $this->assertSame(200, $response['code']);
        $this->assertStringContainsString('Текст новости', $response['body']);
        $this->assertStringContainsString('Удалённый игрок', $response['body']);
        $this->assertStringNotContainsString('?user=999999', $response['body']);
    }

    public function testValidInvitationKeepsDeletedAuthorIdInHistory(): void
    {
        $this->dbExec('INSERT INTO kolhoz_collective_invite (id_user,id_collective,id_who) VALUES (2,1,999999)');
        $this->get('?settings&invite_collective=yes&t=' . $this->csrfToken(), false);
        $this->assertSame('1', (string)$this->dbValue('SELECT id_collective FROM kolhoz_collective_user WHERE id_user = 2'));
        $this->assertSame('999999', (string)$this->dbValue("SELECT id_who FROM kolhoz_collective_history WHERE id_user = 2 AND type = 'in' ORDER BY id DESC LIMIT 1"));
    }

}
