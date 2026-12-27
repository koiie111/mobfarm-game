<?php
final class MineSingleReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>99,'rating'=>0,'money'=>10000,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->dbExec("INSERT INTO kolhoz_quarry (id,name,`count`,cena,rating,time) VALUES (1,'Тест',1,1,10,600)");
        $this->dbExec('INSERT INTO kolhoz_mine (id,id_user,id_plant2,bomb,time) VALUES (1,3,0,0,0)');
        $this->loginAs('t_mid');
    }
    private function link(string $prefix): string
    {
        $body=$this->get('?mymine',false)['body'];
        preg_match('~href=[\'"]('.preg_quote($prefix,'~').'&once=[a-f0-9]{64}&t=[a-f0-9]{64})[\'"]~',$body,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }
    public function testOldBombCannotAffectNextCycle(): void
    {
        $path=$this->link('?mymine&bomb=1');
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT bomb FROM kolhoz_mine WHERE id=1'));
        $this->dbExec('UPDATE kolhoz_mine SET bomb=0 WHERE id=1');
        $before=$this->user('t_mid')['rating'];
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame($before,$this->user('t_mid')['rating']);
        self::assertSame(0,(int)$this->dbValue('SELECT bomb FROM kolhoz_mine WHERE id=1'));
        self::assertSame(200,$this->get($this->link('?mymine&bomb=1'),false)['code']);
    }
    private function workLink(): string
    {
        $body=$this->get('?mymine&hat_work=1',false)['body'];
        preg_match('~href=[\'"](\?mymine&hat_work=1&select=1&once=[a-f0-9]{64}&t=[a-f0-9]{64})[\'"]~',$body,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }
    public function testOldWorkCannotAffectNextCycle(): void
    {
        $this->dbExec('UPDATE kolhoz_mine SET bomb=1 WHERE id=1');
        $path=$this->workLink();
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT id_plant2 FROM kolhoz_mine WHERE id=1'));
        $this->dbExec('UPDATE kolhoz_mine SET id_plant2=0,bomb=1 WHERE id=1');
        $before=$this->user('t_mid');
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame($before['money'],$this->user('t_mid')['money']);
        self::assertSame($before['rating'],$this->user('t_mid')['rating']);
        self::assertSame(0,(int)$this->dbValue('SELECT id_plant2 FROM kolhoz_mine WHERE id=1'));
        self::assertSame(200,$this->get($this->workLink(),false)['code']);
    }
    public function testChoosingMineResourcePreservesCellarRecipeAndControlsMining(): void
    {
        $this->dbExec("INSERT INTO kolhoz_quarry (id,name,`count`,cena,rating,time) VALUES (2,'Другой',1,7,3,600)");
        $this->setUser('t_mid',['last_mine'=>2,'last_recipes'=>4,'last_plant2'=>5]);
        $this->dbExec('UPDATE kolhoz_mine SET bomb=1 WHERE id=1');
        $before=$this->get('?mymine',false)['body'];
        self::assertStringContainsString('Добыча <span>Другой</span>',$before);
        $page=$this->get('?mymine&change_mine',false)['body'];
        preg_match('~href=[\'"](\?mymine&change_mine&select=1&once=[a-f0-9]{64}&t=[a-f0-9]{64})[\'"]~',$page,$match);
        self::assertNotEmpty($match);
        $this->get($match[1],false);
        $user=$this->user('t_mid');
        self::assertSame(1,(int)$user['last_mine']);
        self::assertSame(4,(int)$user['last_recipes']);
        self::assertSame(5,(int)$user['last_plant2']);
        $page=$this->get('?mymine&change_mine',false)['body'];
        preg_match('~href=[\'"](\?mymine&change_mine&select=2&once=[a-f0-9]{64}&t=[a-f0-9]{64})[\'"]~',$page,$second);
        self::assertNotEmpty($second);
        self::assertSame(200,$this->get($second[1],false)['code']);
        self::assertSame(409,$this->get($match[1],false)['code']);
        self::assertSame(2,(int)$this->user('t_mid')['last_mine']);
        $page=$this->get('?mymine&change_mine',false)['body'];
        preg_match('~href=[\'"](\?mymine&change_mine&select=1&once=[a-f0-9]{64}&t=[a-f0-9]{64})[\'"]~',$page,$fresh);
        self::assertNotEmpty($fresh);
        $this->get($fresh[1],false);
        $body=$this->get('?mymine',false)['body'];
        self::assertStringContainsString('Добыча <span>Тест</span>',$body);
        preg_match('~href=[\'"](\?mymine&hat_work=1&select=1&once=[a-f0-9]{64}&t=[a-f0-9]{64})[\'"]~',$body,$work);
        self::assertNotEmpty($work);
        $this->get($work[1],false);
        self::assertSame(1,(int)$this->dbValue('SELECT id_plant2 FROM kolhoz_mine WHERE id=1'));
        self::assertSame('9999',test_amount($this->user('t_mid')['money']));
        self::assertSame(4,(int)$this->user('t_mid')['last_recipes']);
    }
    public function testMissingMineOrderDoesNotChangeCellarOrSelection(): void
    {
        $this->setUser('t_mid',['last_mine'=>1,'last_recipes'=>4,'last_plant2'=>5]);
        $page=$this->get('?mymine&gos&t='.$this->csrfToken(),false);
        self::assertSame(200,$page['code']);
        self::assertStringContainsString('В текущем госзаказе нет сырья шахты',$page['body']);
        $user=$this->user('t_mid');
        self::assertSame(1,(int)$user['last_mine']);
        self::assertSame(4,(int)$user['last_recipes']);
        self::assertSame(5,(int)$user['last_plant2']);
    }

    public function testOldMagnetCannotCollectNextCycle(): void
    {
        $this->dbExec('UPDATE kolhoz_mine SET id_plant2=1,bomb=1,time=0 WHERE id=1');
        $path=$this->link('?mymine&magnet=1');
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame('1',(string)$this->dbValue('SELECT count FROM kolhoz_storage WHERE id_user=3 AND id_plant2=1'));
        $this->dbExec('UPDATE kolhoz_mine SET id_plant2=1,bomb=1,time=0 WHERE id=1');
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame('1',(string)$this->dbValue('SELECT count FROM kolhoz_storage WHERE id_user=3 AND id_plant2=1'));
        self::assertSame(1,(int)$this->dbValue('SELECT id_plant2 FROM kolhoz_mine WHERE id=1'));
        self::assertSame(200,$this->get($this->link('?mymine&magnet=1'),false)['code']);
        self::assertSame('2',(string)$this->dbValue('SELECT count FROM kolhoz_storage WHERE id_user=3 AND id_plant2=1'));
    }
    public function testMagnetRollbackRestoresClaim(): void
    {
        $this->dbExec('UPDATE kolhoz_mine SET id_plant2=1,bomb=1,time=0 WHERE id=1');
        $path=$this->link('?mymine&magnet=1');
        self::assertTrue(self::db()->query("CREATE TRIGGER test_magnet_fail BEFORE INSERT ON kolhoz_storage FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(1,(int)$this->dbValue('SELECT id_plant2 FROM kolhoz_mine WHERE id=1'));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS test_magnet_fail'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame('1',(string)$this->dbValue('SELECT count FROM kolhoz_storage WHERE id_user=3 AND id_plant2=1'));
    }
    public function testConcurrentMagnetCopiesCollectOnce(): void
    {
        $this->dbExec('UPDATE kolhoz_mine SET id_plant2=1,bomb=1,time=0 WHERE id=1');
        $path=$this->link('?mymine&magnet=1');
        $jar=tempnam(sys_get_temp_dir(),'mine-session-'); copy($this->jar(),$jar);
        $multi=curl_multi_init(); $handles=[];
        try {
            foreach ([$this->jar(),$jar] as $cookies) {
                $curl=curl_init(TEST_BASE.'/'.$path);
                curl_setopt_array($curl,[CURLOPT_COOKIEFILE=>$cookies,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15]);
                curl_multi_add_handle($multi,$curl); $handles[]=$curl;
            }
            do { self::assertSame(CURLM_OK,curl_multi_exec($multi,$running)); if ($running) curl_multi_select($multi,0.1); } while ($running);
            $codes=array_map(static fn($curl)=>curl_getinfo($curl,CURLINFO_HTTP_CODE),$handles);
            sort($codes); self::assertSame([302,409],$codes);
        } finally {
            foreach ($handles as $curl) { curl_multi_remove_handle($multi,$curl); unset($curl); }
            curl_multi_close($multi); unlink($jar);
        }
        self::assertSame('1',(string)$this->dbValue('SELECT count FROM kolhoz_storage WHERE id_user=3 AND id_plant2=1'));
    }
    public function testWorkUsesCurrentPriceAndRestoresClaimOnFailure(): void
    {
        $this->dbExec('UPDATE kolhoz_mine SET bomb=1 WHERE id=1');
        $path=$this->workLink();
        $this->dbExec('UPDATE kolhoz_quarry SET cena=25 WHERE id=1');
        self::assertTrue(self::db()->query("CREATE TRIGGER test_work_fail BEFORE UPDATE ON kolhoz_mine FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame('10000',test_amount($this->user('t_mid')['money']));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS test_work_fail'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame('9975',test_amount($this->user('t_mid')['money']));
    }
    public function testBombFailureRestoresClaimAndCompoundIsRejected(): void
    {
        $path=$this->link('?mymine&bomb=1');
        self::assertSame(400,$this->get($path.'&magnet=1',false)['code']);
        self::assertSame(0,(int)$this->dbValue('SELECT bomb FROM kolhoz_mine WHERE id=1'));
        self::assertTrue(self::db()->query("CREATE TRIGGER test_bomb_fail BEFORE UPDATE ON kolhoz_mine FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test'"));
        try { self::assertSame(500,$this->get($path,false)['code']); }
        finally { self::db()->query('DROP TRIGGER IF EXISTS test_bomb_fail'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT bomb FROM kolhoz_mine WHERE id=1'));
    }
}
