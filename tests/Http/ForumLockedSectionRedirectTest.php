<?php

final class ForumLockedSectionRedirectTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->dbExec("INSERT INTO kolhoz_forum (id,type,name,visit,locked,admod) VALUES (9001,'razdel','Закрытый раздел','','1','0')");
        $this->dbExec("INSERT INTO kolhoz_forum (id,type,name,mother,visit,time,time_obnov) VALUES (9002,'tema','Закрытая тема',9001,'',1,1)");
        $this->dbExec("INSERT INTO kolhoz_forum (type,mother,id_user,msg,time) VALUES ('komm',9002,1,'Первое сообщение',1)");
        $this->setUser('t_mid', ['level'=>99, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_mid');
    }

    private function withoutRedirect(string $path, ?array $data=null): array
    {
        $ch=curl_init(TEST_BASE.'/'.$path);
        $options=[CURLOPT_RETURNTRANSFER=>true, CURLOPT_HEADER=>true, CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_COOKIEFILE=>$this->jar(), CURLOPT_COOKIEJAR=>$this->jar(), CURLOPT_TIMEOUT=>30];
        if ($data!==null) { $options[CURLOPT_POST]=true; $options[CURLOPT_POSTFIELDS]=http_build_query($data); }
        curl_setopt_array($ch,$options);
        $raw=curl_exec($ch);
        self::assertIsString($raw);
        return ['code'=>(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE), 'raw'=>$raw];
    }

    public function testLockedSectionStopsViewBeforeRewards(): void
    {
        $before=$this->user('t_mid');
        $view=$this->withoutRedirect('?forum=9002');
        self::assertSame(302,$view['code']);
        self::assertStringNotContainsString('Закрытая тема',$view['raw']);
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_forum_visit WHERE id_forum=9002 AND id_user=3'));
        self::assertSame((string)$before['rubies'],(string)$this->user('t_mid')['rubies']);
    }

    public function testLockedSectionStopsCommentBeforeRewards(): void
    {
        $this->dbExec("UPDATE kolhoz_forum SET locked='0' WHERE id=9001");
        $once=$this->forumReplyOnce(9002);
        $this->dbExec("UPDATE kolhoz_forum SET locked='1' WHERE id=9001");
        $before=$this->user('t_mid');
        $token=$this->csrfToken();
        $post=$this->withoutRedirect('?forum=9002&add=ok',['msg'=>'Новый ответ','t'=>$token,'once'=>$once]);
        self::assertSame(302,$post['code']);
        self::assertSame(1,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_forum WHERE mother=9002 AND type='komm'"));
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_forum_visit WHERE id_forum=9002 AND id_user=3'));
        $after=$this->user('t_mid');
        foreach (['money','rubies','forumpost'] as $field) self::assertSame((string)$before[$field],(string)$after[$field]);
    }

    public function testOpenSectionStillAllowsCommentAndModeratorCanViewLocked(): void
    {
        $this->dbExec("UPDATE kolhoz_forum SET locked='0' WHERE id=9001");
        $once=$this->forumReplyOnce(9002);
        $before=$this->user('t_mid');
        $post=$this->withoutRedirect('?forum=9002&add=ok',['msg'=>'Разрешённый ответ','t'=>$this->csrfToken(),'once'=>$once]);
        self::assertSame(302,$post['code']);
        self::assertSame(2,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_forum WHERE mother=9002 AND type='komm'"));
        self::assertSame((int)$before['rubies']+10,(int)$this->user('t_mid')['rubies']);
        $this->dbExec("UPDATE kolhoz_forum SET locked='1' WHERE id=9001");
        $this->newSession();
        $this->loginAs('t_admin');
        $view=$this->withoutRedirect('?forum=9002');
        self::assertSame(200,$view['code']);
        self::assertStringContainsString('Закрытая тема',$view['raw']);
    }

    public function testLockedTopicCannotBePostedByOrdinaryPlayer(): void
    {
        $this->dbExec("UPDATE kolhoz_forum SET locked='0' WHERE id=9001");
        $once=$this->forumReplyOnce(9002);
        $this->dbExec("UPDATE kolhoz_forum SET locked='1' WHERE id=9002");
        $before=$this->user('t_mid');
        $post=$this->withoutRedirect('?forum=9002&add=ok',['msg'=>'Закрытый ответ','t'=>$this->csrfToken(),'once'=>$once]);
        self::assertSame(403,$post['code']);
        self::assertSame(1,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_forum WHERE mother=9002 AND type='komm'"));
        $after=$this->user('t_mid');
        foreach (['money','rubies','forumpost'] as $field) self::assertSame((string)$before[$field],(string)$after[$field]);
    }

    public function testConcurrentTopicLockIsRecheckedInsideTransaction(): void
    {
        $this->dbExec("UPDATE kolhoz_forum SET locked='0' WHERE id=9001");
        $once=$this->forumReplyOnce(9002);
        $before=$this->user('t_mid');
        $token=$this->csrfToken();
        $db=self::db();
        $db->begin_transaction();
        $db->query("UPDATE kolhoz_forum SET locked='1' WHERE id=9002");
        $ch=curl_init(TEST_BASE.'/?forum=9002&add=ok');
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true, CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_COOKIEFILE=>$this->jar(), CURLOPT_COOKIEJAR=>$this->jar(), CURLOPT_TIMEOUT=>10,
            CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>http_build_query(['msg'=>'Ответ во время закрытия','t'=>$token,'once'=>$once])]);
        $multi=curl_multi_init(); curl_multi_add_handle($multi,$ch);
        try {
            $waiting=false; $deadline=microtime(true)+5;
            do {
                curl_multi_exec($multi,$running);
                $rows=$db->query('SHOW FULL PROCESSLIST');
                while ($row=$rows->fetch_assoc()) {
                    $sql=$row['Info'] ?? '';
                    if (str_contains($sql,'FROM `kolhoz_forum`') && str_contains($sql,'FOR UPDATE')) { $waiting=true; break; }
                }
                if (!$waiting) usleep(10000);
            } while (!$waiting && microtime(true)<$deadline);
            self::assertTrue($waiting,'Запрос должен ждать блокировку темы после чтения снимка');
            $db->commit();
            do { curl_multi_exec($multi,$running); if ($running) curl_multi_select($multi,0.1); } while ($running);
            self::assertSame(403,(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE));
            self::assertSame(1,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_forum WHERE mother=9002 AND type='komm'"));
            $after=$this->user('t_mid');
            foreach (['money','rubies','forumpost'] as $field) self::assertSame((string)$before[$field],(string)$after[$field]);
        } finally {
            $db->rollback();
            curl_multi_remove_handle($multi,$ch);
            curl_multi_close($multi);
        }
    }

    public function testModeratorCanStillPostToLockedTopic(): void
    {
        $this->dbExec("UPDATE kolhoz_forum SET locked='0' WHERE id=9001");
        $this->dbExec("UPDATE kolhoz_forum SET locked='1' WHERE id=9002");
        $this->newSession();
        $this->loginAs('t_admin');
        $once=$this->forumReplyOnce(9002);
        $before=$this->user('t_admin');
        $post=$this->withoutRedirect('?forum=9002&add=ok',['msg'=>'Ответ модератора','t'=>$this->csrfToken(),'once'=>$once]);
        self::assertSame(302,$post['code']);
        self::assertSame(2,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_forum WHERE mother=9002 AND type='komm'"));
        self::assertSame((int)$before['rubies']+10,(int)$this->user('t_admin')['rubies']);
    }

    public function testConcurrentSectionLockIsRecheckedInsideTransaction(): void
    {
        $this->dbExec("UPDATE kolhoz_forum SET locked='0' WHERE id=9001");
        $once=$this->forumReplyOnce(9002);
        $before=$this->user('t_mid');
        $token=$this->csrfToken();
        $db=self::db();
        $db->begin_transaction();
        $db->query("UPDATE kolhoz_forum SET locked='1' WHERE id=9001");
        $ch=curl_init(TEST_BASE.'/?forum=9002&add=ok');
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true, CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_COOKIEFILE=>$this->jar(), CURLOPT_COOKIEJAR=>$this->jar(), CURLOPT_TIMEOUT=>10,
            CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>http_build_query(['msg'=>'Ответ при закрытии раздела','t'=>$token,'once'=>$once])]);
        $multi=curl_multi_init(); curl_multi_add_handle($multi,$ch);
        try {
            $waiting=false; $deadline=microtime(true)+5;
            do {
                curl_multi_exec($multi,$running);
                $rows=$db->query('SHOW FULL PROCESSLIST');
                while ($row=$rows->fetch_assoc()) {
                    $sql=$row['Info'] ?? '';
                    if (str_contains($sql,'FROM `kolhoz_forum`') && str_contains($sql,'FOR UPDATE')) { $waiting=true; break; }
                }
                if (!$waiting) usleep(10000);
            } while (!$waiting && microtime(true)<$deadline);
            self::assertTrue($waiting,'Запрос должен ждать блокировку раздела после чтения снимка');
            $db->commit();
            do { curl_multi_exec($multi,$running); if ($running) curl_multi_select($multi,0.1); } while ($running);
            self::assertSame(403,(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE));
            self::assertSame(1,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_forum WHERE mother=9002 AND type='komm'"));
            $after=$this->user('t_mid');
            foreach (['money','rubies','forumpost'] as $field) self::assertSame((string)$before[$field],(string)$after[$field]);
        } finally {
            $db->rollback();
            curl_multi_remove_handle($multi,$ch);
            curl_multi_close($multi);
        }
    }
}
