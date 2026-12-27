<?php
final class PondBulkSeatReplayTest extends HttpTestCase
{
    private int $recipe;
    protected function setUp(): void
    {
        self::resetDb();
        $this->recipe=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_fish');
        self::assertGreaterThan(0,$this->recipe);
        $this->setUser('t_mid',['level'=>99,'money'=>10000,'rating'=>0,'seeder_f'=>1,'last_plant_f'=>$this->recipe,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_ground_f WHERE id_user=3');
        for ($i=0;$i<4;$i++) $this->dbExec("INSERT INTO kolhoz_ground_f (id_user,id_plant,cultivator,soil,time) VALUES (3,0,'1','0',0)");
        $this->loginAs('t_mid');
    }
    private function action(): string
    {
        $page=$this->get('?f_myfarm',false)['body'];
        preg_match("~href=['\"](\\?f_myfarm&seat_all&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m); return $m[1];
    }
    public function testReplayCannotRefillOrPlantAndFreshPageCan(): void
    {
        $path=$this->action(); self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant=?',[$this->recipe]));
        self::db()->query('DELETE FROM kolhoz_ground_f WHERE id_user=3 ORDER BY id DESC LIMIT 3');
        self::db()->query('UPDATE kolhoz_ground_f SET id_plant=0 WHERE id_user=3');
        $after=$this->user('t_mid');
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3'));
        self::assertSame($after['money'],$this->user('t_mid')['money']);
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant=?',[$this->recipe]));
    }
    public function testChoiceAndRedirectPlantOnce(): void
    {
        $this->setUser('t_mid',['last_plant_f'=>0]);
        $page=$this->get('?f_myfarm&seat_all',false)['body'];
        preg_match("~href=['\"](\\?f_myfarm&seat_all&select=".$this->recipe."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m);
        self::assertSame(200,$this->get($m[1],false)['code']);
        self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant=?',[$this->recipe]));
        self::db()->query('UPDATE kolhoz_ground_f SET id_plant=0 WHERE id_user=3');
        self::assertSame(409,$this->get($m[1],false)['code']);
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant=?',[$this->recipe]));
    }
    public function testInsufficientBalanceRollsBackRefillAndAllowsRetry(): void
    {
        $this->dbExec('UPDATE kolhoz_fish SET cena=11 WHERE id=?',[$this->recipe]);
        $this->setUser('t_mid',['money'=>0]);
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params);
        self::db()->query('DELETE FROM kolhoz_ground_f WHERE id_user=3 ORDER BY id DESC LIMIT 3');
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3'));
        self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        $this->setUser('t_mid',['money'=>1000]);
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant=?',[$this->recipe]));
    }
    public function testFailureRollsBackRefillCostAndClaim(): void
    {
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params); $before=$this->user('t_mid');
        self::db()->query('DELETE FROM kolhoz_ground_f WHERE id_user=3 ORDER BY id DESC LIMIT 3');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco04_pond_seat_failure BEFORE UPDATE ON kolhoz_ground_f FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3'));
            self::assertSame($before['money'],$this->user('t_mid')['money']);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco04_pond_seat_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
    }
    public function testMissingCsrfNonceAndCompoundRequestCannotInitialize(): void
    {
        $path=$this->action();
        self::db()->query('DELETE FROM kolhoz_ground_f WHERE id_user=3');
        self::assertSame(403,$this->get(preg_replace('/&t=[a-f0-9]{64}/','',$path),false)['code']);
        self::assertSame(409,$this->get(preg_replace('/&once=[a-f0-9]{64}/','',$path),false)['code']);
        self::assertSame(400,$this->get($path.'&water_all',false)['code']);
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3'));
    }
    public function testMixedSetAndFullCostWithInsufficientFunds(): void
    {
        $this->dbExec('UPDATE kolhoz_fish SET cena=11 WHERE id=?',[$this->recipe]);
        // Две готовые, одна грязная и одна занятая.
        self::db()->query("UPDATE kolhoz_ground_f SET cultivator='0' WHERE id_user=3 ORDER BY id LIMIT 1");
        self::db()->query("UPDATE kolhoz_ground_f SET id_plant=999999 WHERE id_user=3 ORDER BY id DESC LIMIT 1");
        $this->setUser('t_mid',['money'=>'19.125']);
        $path=$this->action();
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame('19.125',test_amount($this->user('t_mid')['money']));
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant=?',[$this->recipe]));
        $this->setUser('t_mid',['money'=>20]);
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame('0',test_amount($this->user('t_mid')['money']));
        self::assertSame(2,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant=?',[$this->recipe]));
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant=999999'));
    }
    public function testTwoSessionsCompeteForTheSameReadyPlaces(): void
    {
        $this->dbExec('UPDATE kolhoz_fish SET cena=11 WHERE id=?',[$this->recipe]);
        $first=$this->action();
        $jar=tempnam(sys_get_temp_dir(),'bulk-seat-');
        copy($this->jar(),$jar);
        $this->newSession();
        $this->loginAs('t_mid');
        $second=$this->action();
        $before=$this->user('t_mid');
        $multi=curl_multi_init(); $handles=[];
        try {
            foreach ([[$first,$jar],[$second,$this->jar()]] as [$path,$cookies]) {
                $curl=curl_init(TEST_BASE.'/'.$path);
                curl_setopt_array($curl,[CURLOPT_COOKIEFILE=>$cookies,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15]);
                curl_multi_add_handle($multi,$curl); $handles[]=$curl;
            }
            do {
                self::assertSame(CURLM_OK,curl_multi_exec($multi,$running));
                if ($running) curl_multi_select($multi,0.1);
            } while ($running);
            foreach ($handles as $curl) self::assertContains(curl_getinfo($curl,CURLINFO_HTTP_CODE),[200,302]);
        } finally {
            foreach ($handles as $curl) { curl_multi_remove_handle($multi,$curl); unset($curl); }
            curl_multi_close($multi); unlink($jar);
        }
        self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant=?',[$this->recipe]));
        self::assertSame(40,(int)$before['money']-(int)$this->user('t_mid')['money']);
    }
}
