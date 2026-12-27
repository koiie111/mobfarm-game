<?php
final class StorageAtomicSaleTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'money'=>1000,'double_res'=>0,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_storage WHERE id_user=2');
        self::db()->query('DELETE FROM kolhoz_collective_user WHERE id_user=2');
        self::db()->query("INSERT INTO kolhoz_quarry (id,name,money,`count`) VALUES (277,'Тест',12,1) ON DUPLICATE KEY UPDATE money=12,`count`=1");
        $this->dbExec("INSERT INTO kolhoz_storage (id_user,id_plant2,`count`,arena) VALUES (2,277,10,'0')");
        $this->loginAs('t_novice');
    }
    private function action(): string
    {
        $page=$this->get('?storage',false)['body'];
        preg_match("~href=['\"](\\?storage&sell_all&t=[a-f0-9]{64}(?:&once=[a-f0-9]{64})?)['\"]~",$page,$m);
        self::assertNotEmpty($m); return $m[1];
    }
    public function testFailureRollsBackStockBalanceAndClaim(): void
    {
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params); $before=$this->user('t_novice');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_storage_failure BEFORE DELETE ON kolhoz_storage FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame($before['money'],$this->user('t_novice')['money']);
            self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_storage WHERE id_user=2'));
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_storage_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_storage WHERE id_user=2'));
        self::assertSame(409,$this->get($path,false)['code']);
    }
    public function testTwoSessionsDoNotSellOneStockTwice(): void
    {
        $first=$this->action(); $jarOne=tempnam(sys_get_temp_dir(),'mf_sale_');
        self::assertNotFalse($jarOne); self::assertTrue(copy($this->jar(),$jarOne));
        $this->newSession(); $this->loginAs('t_novice'); $second=$this->action(); $jarTwo=$this->jar();
        $before=$this->user('t_novice'); $db=self::db();
        if (TEST_DB_NAME!=='kolhoz_test') throw new RuntimeException('Недопустимая тестовая БД');
        $monitor=new mysqli(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME);
        if ($monitor->connect_errno) throw new RuntimeException('Нет тестового подключения');
        $multi=curl_multi_init(); $handles=[]; $locked=false;
        try {
            self::assertTrue($db->begin_transaction()); $locked=true;
            self::assertNotFalse($db->query('SELECT id FROM kolhoz_storage WHERE id_user=2 FOR UPDATE'));
            foreach ([[$first,$jarOne],[$second,$jarTwo]] as [$path,$jar]) {
                $ch=curl_init(TEST_BASE.'/'.$path);
                curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_TIMEOUT=>20,CURLOPT_COOKIEFILE=>$jar]);
                curl_multi_add_handle($multi,$ch); $handles[]=$ch;
                $deadline=microtime(true)+8; $waiting=0;
                do {
                    curl_multi_exec($multi,$running);
                    $result=$monitor->query("SELECT COUNT(*) FROM information_schema.processlist WHERE ID<>CONNECTION_ID() AND DB=DATABASE() AND COMMAND IN ('Query','Execute') AND (INFO LIKE '%kolhoz_user%' OR INFO LIKE '%kolhoz_storage%')");
                    if (!$result) throw new RuntimeException('Не удалось проверить ожидания блокировки');
                    $waiting=(int)$result->fetch_row()[0]; $result->free();
                    if ($waiting>=count($handles)) break;
                    usleep(10000);
                } while (microtime(true)<$deadline);
                self::assertGreaterThanOrEqual(count($handles),$waiting,'Ожидается блокировка продажи');
            }
            self::assertTrue($db->commit()); $locked=false;
            do { curl_multi_exec($multi,$running); if ($running) curl_multi_select($multi,0.1); } while ($running);
            foreach ($handles as $ch) self::assertSame(200,(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE));
            self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_storage WHERE id_user=2'));
            self::assertSame((string)((int)$before['money']+120),test_amount($this->user('t_novice')['money']));
        } finally {
            if ($locked) $db->rollback();
            foreach ($handles as $ch) { curl_multi_remove_handle($multi,$ch); unset($ch); }
            curl_multi_close($multi); $monitor->close(); unlink($jarOne);
        }
    }
}
