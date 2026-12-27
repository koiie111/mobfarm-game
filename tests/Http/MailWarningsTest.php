<?php

final class MailWarningsTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['gardener' => 0, 'garden_time' => 0]);
        $this->loginAs('t_mid');
    }

    public function testMailboxHandlesSystemAndMissingCorrespondent(): void
    {
        $now = time();
        $this->dbExec("INSERT INTO kolhoz_mail (id_user,id_kont,msg,time,type,`read`) VALUES (3,0,'Система',?,'to','1'),(3,999999,'Удалённый игрок',?,'to','1')", [$now, $now]);
        $ids = self::db()->query('SELECT id FROM kolhoz_mail WHERE id_user = 3 ORDER BY id DESC LIMIT 2')->fetch_all(MYSQLI_NUM);
        $this->assertSame(200, $this->get('?mail')['code']);
        foreach ($ids as $row) $this->assertSame(200, $this->get('?mail&msg=' . $row[0])['code']);
        $this->assertSame(200, $this->get('?mail&new_msg')['code']);
        $this->assertSame(200, $this->get('?p_mail')['code']);
    }

    public function testUnknownRecipientCannotReceiveMessage(): void
    {
        $before = (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail');
        $response = $this->post('?mail&new_msg&ok', ['nick' => 'нет такого игрока', 'msg' => 'тест']);
        $this->assertStringContainsString('Фермер не найден', $response['body']);
        $this->assertSame($before, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail'));
    }

    public function testMissingModeratorDoesNotExposeComposeFormForBannedUser(): void
    {
        $this->dbExec("INSERT INTO kolhoz_ban (id_user,id_who,time,msg,izg) VALUES (3,999999,?,'Причина','0')", [time() + 3600]);
        $body = $this->get('?mail&new_msg')['body'];
        $this->assertStringContainsString('Удалённый модератор', $body);
        $this->assertStringNotContainsString("name='msg'", $body);
    }

    public function testFriendListHandlesDeletedAccount(): void
    {
        self::db()->query('INSERT INTO kolhoz_friends (id_user, id_ank) VALUES (3, 999999)');
        $this->assertSame(200, $this->get('?friends')['code']);
    }
    public function testAdminMailboxHandlesAbsentCookieAndUnknownUser(): void
    {
        $this->newSession();
        $this->setUser('t_admin', ['public_mail' => time() + 3600]);
        $this->loginAs('t_admin');
        $this->dbExec("INSERT INTO kolhoz_mail (id_user,id_kont,msg,time,type,`read`) VALUES (1,0,'Система',?,'to','1'),(1,999999,'Удалённый игрок',?,'to','1')", [time(), time()]);
        $ids = self::db()->query('SELECT id FROM kolhoz_mail WHERE id_user = 1 ORDER BY id DESC LIMIT 2')->fetch_all(MYSQLI_NUM);
        $this->assertSame(200, $this->get('?mail_al')['code']);
        foreach ($ids as $row) $this->assertSame(200, $this->get('?mail_al&msg=' . $row[0])['code']);
        $response = $this->get('?mail_al&mail_al_submit=999999&t=' . $this->csrfToken());
        $this->assertStringContainsString('Пользователя с таким ID не существует', $response['body']);
    }

}
