<?php
final class ForumFiveOptionPollTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->dbExec("UPDATE kolhoz_user SET status='3',dostup='1' WHERE id=3");
        $this->dbExec("INSERT INTO kolhoz_forum (id,type,name,visit,locked,admod) VALUES (9001,'razdel','Раздел','','0','0')");
        $this->dbExec("INSERT INTO kolhoz_forum (id,type,name,mother,visit,time,time_obnov) VALUES (9002,'tema','Тема',9001,'',1,1)");
        $this->dbExec("INSERT INTO kolhoz_forum (type,mother,id_user,msg,time) VALUES ('komm',9002,3,'Начало',1)");
        $this->dbExec('INSERT INTO kolhoz_forum_visit (id_forum,id_user) VALUES (9002,3)');
        $this->loginAs('t_mid');
    }
    public function testCreateAndVoteForFifthOption(): void
    {
        $log = getenv('PHP_TEST_ERROR_LOG');
        if ($log !== false) {
            self::assertFileExists($log);
            clearstatcache(true, $log);
            $offset = filesize($log);
        }
        $form=$this->get('?forum=9002&golos');
        self::assertStringContainsString('name=\'var5\'',$form['body']);
        self::assertSame(403,$this->postRaw('?forum=9002&golos',['ok'=>'Добавить'],false)['code']);
        $this->post('?forum=9002&golos',['ok'=>'Добавить','vopr'=>'Вопрос', 'var1'=>'Первый','var2'=>'Второй','var3'=>'Третий','var4'=>'Четвёртый','var5'=>'Пятый'],false);
        $poll=self::db()->query('SELECT id,var1,var2,var3,var4,var5 FROM golos WHERE id_var=9002')->fetch_assoc();
        self::assertNotNull($poll);
        foreach (['Первый','Второй','Третий','Четвёртый','Пятый'] as $i=>$name) self::assertSame($name,$poll['var'.($i+1)]);
        $page=$this->get('?forum=9002',false);
        foreach (range(1,5) as $i) self::assertStringContainsString("value='var$i'",$page['body']);
        $pollId=(int)$poll['id'];
        $this->dbExec("INSERT INTO golos (id_var,name,var1,var2,var3,var4,var5) VALUES (9002,'Другой','А','Б','0','0','0')");
        $otherId=(int)self::db()->insert_id;
        $this->dbExec("INSERT INTO kolhoz_forum (type,mother,id_user,msg,time,golos) VALUES ('komm',9002,3,'Другой опрос',2,?)",[$otherId]);
        self::assertSame(403,$this->postRaw('?forum=9002',['poll_id'=>$pollId,'okay'=>'Голосовать','golosa'=>'var5'],false)['code']);
        $this->post('?forum=9002',['poll_id'=>$pollId,'okay'=>'Голосовать','golosa'=>['var5']],false);
        $this->post('?forum=9002',['poll_id'=>$pollId,'okay'=>'Голосовать','golosa'=>'var9'],false);
        self::assertSame(0,(int)self::db()->query('SELECT COUNT(*) FROM golos_var WHERE id_golos='.$pollId)->fetch_row()[0]);
        $this->dbExec("UPDATE golos SET var5='' WHERE id=?",[$pollId]);
        $this->post('?forum=9002',['poll_id'=>$pollId,'okay'=>'Голосовать','golosa'=>'var5'],false);
        self::assertSame(0,(int)self::db()->query('SELECT COUNT(*) FROM golos_var WHERE id_golos='.$pollId)->fetch_row()[0]);
        $this->dbExec("UPDATE golos SET var5='Пятый' WHERE id=?",[$pollId]);
        $this->post('?forum=9002',['poll_id'=>$pollId,'okay'=>'Голосовать','golosa'=>'var5'],false);
        $votes=self::db()->query('SELECT var5 FROM golos_var WHERE id_user=3 AND id_golos='.(int)$poll['id']);
        self::assertNotFalse($votes,'Пятый вариант голоса должен храниться в golos_var');
        self::assertSame('1',(string)$votes->fetch_row()[0]);
        $this->post('?forum=9002',['poll_id'=>$pollId,'okay'=>'Голосовать','golosa'=>'var5'],false);
        self::assertSame(1,(int)self::db()->query('SELECT COUNT(*) FROM golos_var WHERE id_golos='.$pollId)->fetch_row()[0]);
        self::assertSame(0,(int)self::db()->query('SELECT COUNT(*) FROM golos_var WHERE id_golos='.$otherId)->fetch_row()[0]);
        $result=$this->get('?forum=9002',false);
        self::assertMatchesRegularExpression('/Пятый\\s+1\\/100%/u',strip_tags($result['body']));
        if ($log !== false) {
            $tail = file_get_contents($log, false, null, $offset);
            self::assertIsString($tail);
            self::assertDoesNotMatchRegularExpression('~"kind"\s*:\s*"php_error"|(?:Warning|Notice|Deprecated):~', $tail);
        }
    }
    public function testDisabledAdministratorCannotCreatePoll(): void
    {
        $this->dbExec("UPDATE kolhoz_user SET status='3',dostup='0' WHERE id=3");
        $this->post('?forum=9002&golos',['ok'=>'Добавить','vopr'=>'Нет', 'var1'=>'Да','var2'=>'Нет','var3'=>'','var4'=>'','var5'=>''],false);
        self::assertSame(0,(int)self::db()->query('SELECT COUNT(*) FROM golos WHERE id_var=9002')->fetch_row()[0]);
    }
}
