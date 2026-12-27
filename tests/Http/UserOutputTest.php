<?php
// SEC-07.04.01: ник из БД не должен становиться HTML в профиле и общем оформлении.

final class UserOutputTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
    }

    public function testForumPageParameterCannotEscapeReplyLink(): void
    {
        $author = (int)$this->user('t_rich')['id'];
        $this->dbExec("INSERT INTO kolhoz_forum (id_user, time, mother, type, name, visit) VALUES (?, 1, 0, 'razdel', 'Раздел', '')", [$author]);
        $section = (int)self::db()->insert_id;
        $this->dbExec("INSERT INTO kolhoz_forum (id_user, time, mother, type, name, visit) VALUES (?, 1, ?, 'tema', 'Тема', '')", [$author, $section]);
        $topic = (int)self::db()->insert_id;
        $this->dbExec("INSERT INTO kolhoz_forum (id_user, time, mother, type, msg) VALUES (?, 1, ?, 'komm', 'Начало')", [$author, $topic]);
        $this->dbExec("INSERT INTO kolhoz_forum (id_user, time, mother, type, msg) VALUES (?, 2, ?, 'komm', 'Ответ')", [$author, $topic]);
        $this->loginAs('t_mid');

        $body = $this->get('?forum=' . $topic . '&page=' . rawurlencode("' onmouseover='alert(1)"))['body'];
        $this->assertStringNotContainsString("onmouseover='alert(1)", $body);
        $this->assertStringContainsString('&page=1&otv=', $body);
    }

    public function testGetParameterCannotRevealDatabaseConfiguration(): void
    {
        $this->loginAs('t_mid');
        foreach (['?search_collective&znania=1', '?help=plants&znania=1'] as $path) {
            $body = $this->get($path)['body'];
            $credentialLine = implode('|', [TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME]);
            $this->assertFalse(str_contains($body, $credentialLine), $path);
        }
    }

    public function testStoredNickIsEscapedInProfile(): void
    {
        $nick = '<b>x</b>';
        $this->setUser('t_rich', ['nick' => $nick]);
        $id = (int)$this->dbValue('SELECT id FROM kolhoz_user WHERE nick = ?', [$nick]);
        $this->loginAs('t_mid');
        $body = $this->get('?user=' . $id)['body'];
        $this->assertStringNotContainsString($nick, $body);
        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $body);
    }

    public function testStoredNickIsEscapedInCommonNameRenderer(): void
    {
        $nick = '<b>x</b>';
        $this->setUser('t_rich', ['nick' => $nick]);
        $friend = (int)$this->dbValue('SELECT id FROM kolhoz_user WHERE nick = ?', [$nick]);
        $me = (int)$this->user('t_mid')['id'];
        $this->dbExec('INSERT INTO kolhoz_friends (id_user, id_ank) VALUES (?, ?)', [$me, $friend]);
        $this->loginAs('t_mid');
        $body = $this->get('?friends')['body'];
        $this->assertStringNotContainsString($nick, $body);
        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $body);
    }

    public function testOwnNickIsEscapedInFooter(): void
    {
        $this->setUser('t_mid', ['nick' => '<b>x</b>']);
        $this->loginAs('<b>x</b>');
        $body = $this->get('?myfarm')['body'];
        $this->assertStringNotContainsString('<b>x</b>', $body);
        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $body);
    }

    public function testAnnouncementFieldsAreEscaped(): void
    {
        $this->dbExec("INSERT INTO obyv (name, opis, id_user, ssylka, dostup) VALUES (?, ?, ?, '', '')", ['<b>x</b>', '<i>y</i>', (int)$this->user('t_mid')['id']]);
        $this->loginAs('t_mid');
        $body = $this->get('?obyv')['body'];
        $this->assertStringNotContainsString('<b>x</b>', $body);
        $this->assertStringNotContainsString('<i>y</i>', $body);
        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $body);
        $this->assertStringContainsString('&lt;i&gt;y&lt;/i&gt;', $body);
    }

    public function testStoredNickIsEscapedOnRelatedPages(): void
    {
        $nick = '<b>x</b>';
        $this->setUser('t_rich', ['nick' => $nick]);
        $this->loginAs('t_mid');
        foreach (['?uf=4', '?upf=4', '?uc=4', '?uw=4', '?ug=4', '?uo=4', '?presents=4&do', '?user=4&farm', '?user=4&texnika'] as $path) {
            $body = $this->get($path)['body'];
            $this->assertStringNotContainsString($nick, $body, $path);
        }
    }

    public function testGiftTitleIsEscapedInAdminForm(): void
    {
        $this->dbExec('UPDATE kolhoz_gift SET name = ? WHERE id = 3', ["' onfocus='alert(1)"]);
        $this->loginAs('t_admin');
        $body = $this->get('?admin=gifts&cat=2&edit=3')['body'];
        $this->assertStringNotContainsString("value='' onfocus='alert(1)'", $body);
        $this->assertStringContainsString('&#039; onfocus=&#039;alert(1)', $body);
    }
}
