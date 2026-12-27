<?php

final class CsrfForumReplyTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->dbExec("INSERT INTO kolhoz_forum (id,type,name,visit,locked,admod) VALUES (9001,'razdel','Раздел','','0','0')");
        $this->dbExec("INSERT INTO kolhoz_forum (id,type,name,mother,visit,time,time_obnov) VALUES (9002,'tema','Тема',9001,'',1,1)");
        $this->dbExec("INSERT INTO kolhoz_forum (type,mother,id_user,msg,time) VALUES ('komm',9002,3,'Начало',1)");
        $this->dbExec('INSERT INTO kolhoz_forum_visit (id_forum,id_user) VALUES (9002,3)');
        $this->loginAs('t_mid');
    }

    private function state(): array
    {
        return [self::db()->query('SELECT rubies,money FROM kolhoz_user WHERE id=3')->fetch_assoc(),
            (int)self::db()->query("SELECT COUNT(*) FROM kolhoz_forum WHERE mother=9002 AND type='komm'")->fetch_row()[0]];
    }

    public function testMissingTokenAndInvalidMessageDoNotAwardOrPost(): void
    {
        $once=$this->forumReplyOnce(9002);
        $before=$this->state();
        $this->assertSame(403, $this->get('?forum=9002&add=ok', false)['code']);
        $this->assertSame($before, $this->state());
        $this->assertSame(403, $this->postRaw('?forum=9002&add=ok', ['msg'=>'Ответ'], false)['code']);
        $this->assertSame($before, $this->state());
        $this->post('?forum=9002&add=ok', ['msg'=>'', 'once'=>$once], false);
        $this->assertSame($before, $this->state());
    }

    public function testValidReplyKeepsBothRewards(): void
    {
        $once=$this->forumReplyOnce(9002);
        [$before,$comments]=$this->state();
        $this->post('?forum=9002&add=ok', ['msg'=>'Ответ', 'once'=>$once], false);
        [$after,$newComments]=$this->state();
        $this->assertSame((int)$before['rubies']+10, (int)$after['rubies']);
        $this->assertSame((int)$before['money']+10, (int)$after['money']);
        $this->assertSame($comments+1, $newComments);
    }
}
