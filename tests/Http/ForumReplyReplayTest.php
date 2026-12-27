<?php

final class ForumReplyReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->dbExec("INSERT INTO kolhoz_forum (id,type,name,visit,locked,admod) VALUES (9001,'razdel','Раздел','','0','0')");
        $this->dbExec("INSERT INTO kolhoz_forum (id,type,name,mother,visit,time,time_obnov) VALUES (9002,'tema','Тема',9001,'',1,1),(9003,'tema','Другая тема',9001,'',1,1)");
        $this->dbExec("INSERT INTO kolhoz_forum (type,mother,id_user,msg,time) VALUES ('komm',9002,3,'Первое',1),('komm',9003,3,'Первое',1)");
        $this->setUser('t_mid', ['level'=>99, 'rating'=>0, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_mid');
    }

    private function state(): array
    {
        $user=$this->user('t_mid');
        return ['rubies'=>test_amount($user['rubies']), 'money'=>test_amount($user['money']),
            'forumpost'=>test_amount($user['forumpost']),
            'comments'=>(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_forum WHERE mother=9002 AND type='komm'"),
            'other'=>(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_forum WHERE mother=9003 AND type='komm'")];
    }

    public function testOneReplyCannotReplayButNewFormCan(): void
    {
        $once=$this->forumReplyOnce(9002); $before=$this->state();
        self::assertSame(200, $this->post('?forum=9002&add=ok', ['msg'=>'Ответ', 'once'=>$once], false)['code']);
        $first=$this->state();
        self::assertSame((int)$before['rubies']+10, (int)$first['rubies']);
        self::assertSame((int)$before['money']+10, (int)$first['money']);
        self::assertSame((int)$before['forumpost']+1, (int)$first['forumpost']);
        self::assertSame($before['comments']+1, $first['comments']);
        self::assertSame(409, $this->post('?forum=9002&add=ok', ['msg'=>'Ответ', 'once'=>$once], false)['code']);
        self::assertSame($first, $this->state());
        self::assertSame(200, $this->post('?forum=9002&add=ok', ['msg'=>'Ещё ответ', 'once'=>$this->forumReplyOnce(9002)], false)['code']);
        $after=$this->state();
        self::assertSame((int)$first['rubies']+10, (int)$after['rubies']);
        self::assertSame((int)$first['money']+10, (int)$after['money']);
        self::assertSame($first['comments']+1, $after['comments']);
    }

    public function testLateFailureRollsBackReplyRewardsVisitsAndClaim(): void
    {
        $once=$this->forumReplyOnce(9002);
        $this->dbExec('INSERT IGNORE INTO kolhoz_forum_visit (id_forum,id_user) VALUES (9002,4)');
        $before=$this->state();
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_forum_reply_failure BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.forumpost <> OLD.forumpost THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic failure'; END IF; END"));
        try {
            self::assertSame(500, $this->post('?forum=9002&add=ok', ['msg'=>'Ответ', 'once'=>$once], false)['code']);
            self::assertSame($before, $this->state());
            self::assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_forum_visit WHERE id_forum=9002 AND id_user=4'));
            self::assertSame('0', (string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)', [hash('sha256', $once)]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_forum_reply_failure'); }
        self::assertSame(200, $this->post('?forum=9002&add=ok', ['msg'=>'Ответ', 'once'=>$once], false)['code']);
        self::assertSame($before['comments']+1, $this->state()['comments']);
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_forum_visit WHERE id_forum=9002 AND id_user=4'));
    }

    public function testCsrfAndTopicScope(): void
    {
        $once=$this->forumReplyOnce(9002); $before=$this->state();
        self::assertSame(403, $this->postRaw('?forum=9002&add=ok', ['msg'=>'Ответ', 'once'=>$once], false)['code']);
        self::assertSame(409, $this->post('?forum=9002&add=ok', ['msg'=>'Ответ'], false)['code']);
        self::assertSame(409, $this->post('?forum=9003&add=ok', ['msg'=>'Ответ', 'once'=>$once], false)['code']);
        self::assertSame($before, $this->state());
        self::assertSame(200, $this->post('?forum=9002&add=ok', ['msg'=>'Ответ', 'once'=>$once], false)['code']);
        self::assertSame($before['comments']+1, $this->state()['comments']);
    }
}
