<?php

final class Utf8TextHttpTest extends HttpTestCase
{
    protected function setUp(): void { self::resetDb(); }

    public function testSixteenCyrillicCharactersPassRegistration(): void
    {
        $nick = str_repeat('ё', 16);
        $this->get('?reG');
        $this->post('?reG', ['nick'=>$nick, 'password'=>'test123', 'password2'=>'test123', 'email'=>'utf8-nick@example.test', 'pol'=>'1']);
        self::assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_user WHERE nick=?', [$nick]));
    }

    public function testPasswordByteLimitStillRejectsOverlongEmoji(): void
    {
        $nick = 'ТестПароля';
        $password = str_repeat('🌻', 9); // 36 байт: прежний лимит — 32.
        $this->get('?reG');
        $this->post('?reG', ['nick'=>$nick, 'password'=>$password, 'password2'=>$password, 'email'=>'utf8-password@example.test', 'pol'=>'1']);
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_user WHERE nick=?', [$nick]));
    }

    public function testLongCyrillicPreviewEndsOnCharacterBoundary(): void
    {
        $text = str_repeat('ё', 16) . 'лишнее';
        $this->dbExec("INSERT INTO kolhoz_mail (id_user,id_kont,time,msg,`read`,type) VALUES (1,2,1,?,'0','to')", [$text]);
        $this->setUser('t_admin', ['public_mail' => time() + 3600]);
        $this->loginAs('t_admin');
        $response = $this->get('?mail_al');
        self::assertSame(200, $response['code']);
        self::assertStringContainsString(str_repeat('ё', 16) . '...', $response['body']);
        self::assertStringNotContainsString($text, $response['body']);
        self::assertTrue(mb_check_encoding($response['body'], 'UTF-8'));
    }
    public function testQuizHintsKeepCyrillicAndEmojiWhole(): void
    {
        $this->dbExec("INSERT INTO chat_vopros (id,vopros,otvet) VALUES (9999,'Тест','🌻ёж')");
        $this->dbExec("INSERT INTO kolhoz_chat (id,type,name,admod) VALUES (621,'room','Умник','0') ON DUPLICATE KEY UPDATE type='room',admod='0'");
        $this->dbExec("INSERT INTO kolhoz_chat (type,mother,id_user,msg,time,umnik_st,vopros) VALUES ('komm',621,2,'Вопрос',?,'1',9999)", [time()-61]);
        $this->loginAs('t_mid');
        $this->get('?chat=621');
        $hint = (string)$this->dbValue("SELECT msg FROM kolhoz_chat WHERE mother=621 AND umnik_st='2' ORDER BY id DESC LIMIT 1");
        self::assertStringContainsString('🌻**', $hint);
        self::assertTrue(mb_check_encoding($hint, 'UTF-8'));
        $this->dbExec("UPDATE kolhoz_chat SET time=? WHERE mother=621 AND umnik_st='2'", [time()-61]);
        $this->get('?chat=621');
        $hint = (string)$this->dbValue("SELECT msg FROM kolhoz_chat WHERE mother=621 AND umnik_st='3' ORDER BY id DESC LIMIT 1");
        self::assertStringContainsString('🌻ё*', $hint);
        self::assertTrue(mb_check_encoding($hint, 'UTF-8'));
    }

}
