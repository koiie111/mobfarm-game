<?php

final class EmojiMessageTest extends HttpTestCase
{
    public function testMessagesWithEmojiAreSavedAndRendered(): void
    {
        $me = (int)$this->user('t_mid')['id'];
        $other = (int)$this->user('t_rich')['id'];
        $message = 'Привет 🌱';
        $this->dbExec("INSERT INTO kolhoz_chat (id_user, type, name, admod) VALUES (?, 'room', 'Комната', '0')", [$me]);
        $room = (int)self::db()->insert_id;
        $this->dbExec("INSERT INTO kolhoz_forum (id_user, type, name, visit) VALUES (?, 'razdel', 'Раздел', '')", [$me]);
        $section = (int)self::db()->insert_id;
        $this->dbExec("INSERT INTO kolhoz_forum (id_user, mother, type, name, visit) VALUES (?, ?, 'tema', 'Тема', '')", [$me, $section]);
        $topic = (int)self::db()->insert_id;
        $this->loginAs('t_mid');

        $this->post("?chat=$room&write=yes&add=ok", ['msg' => $message]);
        self::assertSame($message, $this->dbValue("SELECT msg FROM kolhoz_chat WHERE mother = ? AND type = 'komm'", [$room]));
        self::assertStringContainsString($message, $this->get("?chat=$room&write=yes")['body']);

        $this->post("?forum=$topic&add=ok", ['msg' => $message, 'once' => $this->forumReplyOnce($topic)]);
        self::assertSame($message, $this->dbValue("SELECT msg FROM kolhoz_forum WHERE mother = ? AND type = 'komm'", [$topic]));
        self::assertStringContainsString($message, $this->get("?forum=$topic")['body']);

        $this->post("?mail&new_msg=$other&ok", ['nick' => 't_rich', 'msg' => $message, 'time' => '0']);
        $mail = (int)$this->dbValue("SELECT id FROM kolhoz_mail WHERE id_user = ? AND id_kont = ? AND type = 'at' ORDER BY id DESC LIMIT 1", [$me, $other]);
        self::assertGreaterThan(0, $mail);
        self::assertSame($message, $this->dbValue('SELECT msg FROM kolhoz_mail WHERE id = ?', [$mail]));
        self::assertStringContainsString($message, $this->get("?mail&msg=$mail")['body']);
    }
}
