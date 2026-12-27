<?php

final class ForumPollRedirectTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->dbExec("INSERT INTO kolhoz_forum (id,type,name,visit,locked,admod) VALUES (9001,'razdel','Раздел','','0','0')");
        $this->dbExec("INSERT INTO kolhoz_forum (id,type,name,mother,visit,time,time_obnov) VALUES (9002,'tema','Тема для опроса',9001,'',1,1)");
        $this->dbExec("INSERT INTO kolhoz_forum (type,mother,id_user,msg,time) VALUES ('komm',9002,3,'Начало',1)");
        $this->loginAs('t_admin');
    }

    public function testPollCreationStopsBeforeTopicViewSideEffects(): void
    {
        $before=$this->user('t_admin');
        $ch=curl_init(TEST_BASE.'/?forum=9002&golos');
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_COOKIEFILE=>$this->jar(),CURLOPT_COOKIEJAR=>$this->jar(),CURLOPT_TIMEOUT=>10,
            CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['ok'=>'1','vopr'=>'Вопрос','var1'=>'Да','var2'=>'Нет','var3'=>'','var4'=>'','var5'=>'','t'=>$this->csrfToken()])]);
        $response=curl_exec($ch);
        self::assertIsString($response);
        self::assertSame(302,(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE));
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM golos WHERE id_var=9002'));
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_forum_visit WHERE id_forum=9002 AND id_user=1'));
        self::assertSame((string)$before['rubies'],(string)$this->user('t_admin')['rubies']);
        self::assertStringNotContainsString('Тема для опроса',$response);
    }
}
