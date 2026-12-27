<?php
// SEC-05.12: действия форума, чата, жалоб, тикетов, смайлов и объявлений требуют токен сессии.

final class CsrfGetForumTest extends HttpTestCase
{
    private int $admin;

    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_admin');
        $this->admin = (int)$this->user('t_admin')['id'];
    }

    private function token(): string
    {
        return '&t=' . $this->csrfToken();
    }

    private function rows(string $table, string $where = '1'): int
    {
        return (int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE $where");
    }

    private function insert(string $sql): int
    {
        self::db()->query($sql);
        return (int)self::db()->insert_id;
    }

    /** Запрос без токена и с неверным токеном даёт 403, и состояние не меняется. */
    private function reject(string $path, string $table, string $where = '1'): void
    {
        $before = $this->rows($table, $where);
        foreach (['', '&t=wrong'] as $token) {
            $this->assertSame(403, $this->get($path . $token, false)['code'], $path);
            $this->assertSame($before, $this->rows($table, $where), $path);
        }
    }

    /** Раздел, тема и два сообщения: первое — стартовое, второе — комментарий. */
    private function topic(): array
    {
        $a = $this->admin;
        $razdel = $this->insert("INSERT INTO kolhoz_forum (id_user, time, mother, type, name, pos, visit) VALUES ($a, 1, 0, 'razdel', 'Раздел', 1, '')");
        $tema = $this->insert("INSERT INTO kolhoz_forum (id_user, time, time_obnov, mother, type, name, msg, visit) VALUES ($a, 1, 1, $razdel, 'tema', 'Тема', 'текст', '')");
        $first = $this->insert("INSERT INTO kolhoz_forum (id_user, time, mother, type, msg) VALUES ($a, 1, $tema, 'komm', 'текст')");
        $komm = $this->insert("INSERT INTO kolhoz_forum (id_user, time, mother, type, msg) VALUES ($a, 2, $tema, 'komm', 'ответ')");
        return compact('razdel', 'tema', 'first', 'komm');
    }

    public function testForumLockAndPin(): void
    {
        $t = $this->topic();
        $body = $this->get("?forum={$t['tema']}")['body'];
        $this->assertMatchesRegularExpression('/forum=' . $t['tema'] . '&lock&t=[a-f0-9]{64}/', $body);
        $this->assertMatchesRegularExpression('/forum=' . $t['tema'] . '&pin&t=[a-f0-9]{64}/', $body);

        foreach (['lock' => 'locked', 'pin' => 'pined'] as $action => $col) {
            $this->reject("?forum={$t['tema']}&$action", 'kolhoz_forum', "id = {$t['tema']} AND `$col` = '1'");
            $this->get("?forum={$t['tema']}&$action" . $this->token());
            $this->assertSame(1, $this->rows('kolhoz_forum', "id = {$t['tema']} AND `$col` = '1'"), $action);
        }
    }

    public function testForumDeleteComment(): void
    {
        $t = $this->topic();
        $this->assertMatchesRegularExpression('/forum=' . $t['tema'] . '&del_komm=' . $t['komm'] . '&t=[a-f0-9]{64}/', $this->get("?forum={$t['tema']}")['body']);
        $this->reject("?forum={$t['tema']}&del_komm={$t['komm']}", 'kolhoz_forum', "id = {$t['komm']}");
        $this->get("?forum={$t['tema']}&del_komm={$t['komm']}" . $this->token());
        $this->assertSame(0, $this->rows('kolhoz_forum', "id = {$t['komm']}"));
    }

    public function testForumDeleteTopic(): void
    {
        $t = $this->topic();
        $body = $this->get("?forum={$t['tema']}&del")['body'];
        $this->assertMatchesRegularExpression('/forum=' . $t['tema'] . '&del=ok&t=[a-f0-9]{64}/', $body);
        $this->reject("?forum={$t['tema']}&del=ok", 'kolhoz_forum', "mother = {$t['tema']} OR id = {$t['tema']}");
        $this->get("?forum={$t['tema']}&del=ok" . $this->token());
        $this->assertSame(0, $this->rows('kolhoz_forum', "mother = {$t['tema']} OR id = {$t['tema']}"));
    }

    public function testForumDeleteSection(): void
    {
        $t = $this->topic();
        $body = $this->get("?forum={$t['razdel']}&del")['body'];
        $this->assertMatchesRegularExpression('/forum=' . $t['razdel'] . '&del=ok&t=[a-f0-9]{64}/', $body);
        $this->reject("?forum={$t['razdel']}&del=ok", 'kolhoz_forum');
        $this->get("?forum={$t['razdel']}&del=ok" . $this->token());
        $this->assertSame(0, $this->rows('kolhoz_forum'));
    }

    public function testForumMarkAllRead(): void
    {
        $t = $this->topic();
        $this->assertMatchesRegularExpression('/forum=' . $t['razdel'] . '&proshit&t=[a-f0-9]{64}/', $this->get("?forum={$t['razdel']}")['body']);
        $this->reject("?forum={$t['razdel']}&proshit", 'kolhoz_forum_visit', "id_forum = {$t['tema']} AND id_user = {$this->admin}");
        $this->get("?forum={$t['razdel']}&proshit" . $this->token());
        $this->assertSame(1, $this->rows('kolhoz_forum_visit', "id_forum = {$t['tema']} AND id_user = {$this->admin}"));
    }

    public function testForumSectionOrder(): void
    {
        $a = $this->admin;
        $first = $this->insert("INSERT INTO kolhoz_forum (id_user, time, mother, type, name, pos) VALUES ($a, 1, 0, 'razdel', 'Первый', 1)");
        $second = $this->insert("INSERT INTO kolhoz_forum (id_user, time, mother, type, name, pos) VALUES ($a, 1, 0, 'razdel', 'Второй', 2)");
        $body = $this->get('?forum&moderate')['body'];
        $this->assertMatchesRegularExpression('/forum&moderate&up=' . $second . '&t=[a-f0-9]{64}/', $body);
        $this->assertMatchesRegularExpression('/forum&moderate&down=' . $first . '&t=[a-f0-9]{64}/', $body);

        $this->reject("?forum&moderate&up=$second", 'kolhoz_forum', "id = $second AND pos = 1");
        $this->get("?forum&moderate&up=$second" . $this->token());
        $this->assertSame(1, $this->rows('kolhoz_forum', "id = $second AND pos = 1"));

        $this->reject("?forum&moderate&down=$second", 'kolhoz_forum', "id = $second AND pos = 2");
        $this->get("?forum&moderate&down=$second" . $this->token());
        $this->assertSame(1, $this->rows('kolhoz_forum', "id = $second AND pos = 2"));
    }

    private function room(): array
    {
        $a = $this->admin;
        $room = $this->insert("INSERT INTO kolhoz_chat (id_user, time, mother, pos, type, name) VALUES ($a, 1, 0, 1, 'room', 'Комната')");
        $msg = $this->insert("INSERT INTO kolhoz_chat (id_user, time, mother, type, msg) VALUES ($a, 2, $room, 'komm', 'привет')");
        return compact('room', 'msg');
    }

    public function testChatDeleteMessage(): void
    {
        $c = $this->room();
        $this->assertMatchesRegularExpression('/chat=' . $c['room'] . '&del_komm=' . $c['msg'] . '&t=[a-f0-9]{64}/', $this->get("?chat={$c['room']}&write")['body']);
        $this->reject("?chat={$c['room']}&del_komm={$c['msg']}", 'kolhoz_chat', "id = {$c['msg']}");
        $this->get("?chat={$c['room']}&del_komm={$c['msg']}" . $this->token());
        $this->assertSame(0, $this->rows('kolhoz_chat', "id = {$c['msg']}"));
    }

    public function testChatCleanAndDelete(): void
    {
        $c = $this->room();
        foreach (['clean', 'del'] as $action) {
            $body = $this->get("?chat={$c['room']}&$action")['body'];
            $this->assertMatchesRegularExpression('/chat=' . $c['room'] . '&' . $action . '=ok&t=[a-f0-9]{64}/', $body);
            $this->reject("?chat={$c['room']}&$action=ok", 'kolhoz_chat', "mother = {$c['room']}");
        }
        $this->get("?chat={$c['room']}&clean=ok" . $this->token());
        $this->assertSame(0, $this->rows('kolhoz_chat', "mother = {$c['room']}"));
        $this->assertSame(1, $this->rows('kolhoz_chat', "id = {$c['room']}"));
    }

    public function testChatRoomOrder(): void
    {
        $a = $this->admin;
        $this->insert("INSERT INTO kolhoz_chat (id_user, time, mother, pos, type, name) VALUES ($a, 1, 0, 1, 'room', 'Первая')");
        $second = $this->insert("INSERT INTO kolhoz_chat (id_user, time, mother, pos, type, name) VALUES ($a, 1, 0, 2, 'room', 'Вторая')");
        $this->assertMatchesRegularExpression('/chat&moderate&up=' . $second . '&t=[a-f0-9]{64}/', $this->get('?chat&moderate')['body']);
        $this->reject("?chat&moderate&up=$second", 'kolhoz_chat', "id = $second AND pos = 1");
        $this->get("?chat&moderate&up=$second" . $this->token());
        $this->assertSame(1, $this->rows('kolhoz_chat', "id = $second AND pos = 1"));
    }

    public function testComplaintDelete(): void
    {
        $id = $this->insert("INSERT INTO kolhoz_jalob (id_user, id_jalob, id_who, msg, msg_jalob, `read`) VALUES ('{$this->admin}', '3', '0', 'спам', 'текст', '0')");
        $this->assertMatchesRegularExpression('/jalob&deletej=' . $id . '&t=[a-f0-9]{64}/', $this->get('?jalob')['body']);
        $this->reject("?jalob&deletej=$id", 'kolhoz_jalob');
        $this->get("?jalob&deletej=$id" . $this->token());
        $this->assertSame(0, $this->rows('kolhoz_jalob'));
    }

    public function testComplaintDeleteFromCard(): void
    {
        $id = $this->insert("INSERT INTO kolhoz_jalob (id_user, id_jalob, id_who, msg, msg_jalob, `read`) VALUES ('{$this->admin}', '3', '0', 'спам', 'текст', '0')");
        $this->assertMatchesRegularExpression('/jalob&go=' . $id . '&deletejalob=' . $id . '&t=[a-f0-9]{64}/', $this->get("?jalob&go=$id")['body']);
        $this->reject("?jalob&go=$id&deletejalob=$id", 'kolhoz_jalob');
        $this->get("?jalob&go=$id&deletejalob=$id" . $this->token());
        $this->assertSame(0, $this->rows('kolhoz_jalob'));
    }

    public function testTicketDelete(): void
    {
        $id = $this->insert("INSERT INTO kolhoz_tikets (id_user, id_who, msg, msg_otvet, `read`) VALUES ('3', '0', 'вопрос', '', '0')");
        $this->assertMatchesRegularExpression('/tikets&deletej=' . $id . '&t=[a-f0-9]{64}/', $this->get('?tikets')['body']);
        $this->reject("?tikets&id=$id&deltikets=$id", 'kolhoz_tikets');
        $this->get("?tikets&id=$id&deltikets=$id" . $this->token());
        $this->assertSame(0, $this->rows('kolhoz_tikets'));
    }

    public function testSmileDelete(): void
    {
        $id = $this->insert("INSERT INTO kolhoz_smiles (name, img) VALUES (':)', 'test_smile.gif')");
        $this->assertMatchesRegularExpression('/smiles&delete=' . $id . '&t=[a-f0-9]{64}/', $this->get('?smiles')['body']);
        $this->reject("?smiles&delete=$id", 'kolhoz_smiles', "id = $id");
        $this->get("?smiles&delete=$id" . $this->token(), false);
        $this->assertSame(0, $this->rows('kolhoz_smiles', "id = $id"));
    }

    public function testAnnouncementHide(): void
    {
        $this->insert("INSERT INTO obyv (name, opis, id_user, dostup, ssylka) VALUES ('Новость', 'текст', {$this->admin}, 1, '')");
        $this->setUser('t_admin', ['read_obyv' => 0]);
        $this->assertMatchesRegularExpression('/read_obyv&t=[a-f0-9]{64}/', $this->get('?center')['body']);
        foreach (['', '&t=wrong'] as $token) {
            $this->assertSame(403, $this->get('?center&read_obyv' . $token, false)['code']);
            $this->assertSame(0, (int)$this->user('t_admin')['read_obyv']);
        }
        $this->get('?center&read_obyv' . $this->token());
        $this->assertSame(1, (int)$this->user('t_admin')['read_obyv']);
    }
}
