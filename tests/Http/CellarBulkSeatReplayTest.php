<?php
final class CellarBulkSeatReplayTest extends HttpTestCase
{
    private int $recipe;
    protected function setUp(): void
    {
        self::resetDb();
        $this->recipe=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_plant2');
        self::assertGreaterThan(0,$this->recipe);
        $this->setUser('t_novice',['level'=>99,'rubies'=>10000,'rating'=>0,'seeder2'=>1,'last_plant2'=>$this->recipe,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2');
        for ($i=0;$i<4;$i++) $this->dbExec("INSERT INTO kolhoz_polka2 (id_user,id_plant2,cultivator2,soil2,time) VALUES (2,0,'1','0',0)");
        $this->loginAs('t_novice');
    }
    private function action(): string
    {
        $page=$this->get('?mycellar',false)['body'];
        preg_match("~href=['\"](\\?mycellar&seat_all2&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m); return $m[1];
    }
    public function testSeedDrillRemovedAfterConfirmationKeepsTheBalance(): void
    {
        $path = $this->action();
        $this->setUser('t_novice', ['seeder2' => 0]);
        $before = $this->user('t_novice');
        $this->get($path);
        self::assertSame($before['rubies'], $this->user('t_novice')['rubies']);
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND id_plant2<>0'));
    }

    public function testPlantingAddsBonusesBeforeDoubleDay(): void
    {
        $this->setUser('t_novice', ['scarecrow_time'=>time()+3600, 'vetriak_time'=>time()+3600, 'expdouble'=>date('D')]);
        $base=(float)$this->dbValue('SELECT rating FROM kolhoz_plant2 WHERE id=?', [$this->recipe]);
        $this->get($this->action(), false);
        self::assertEqualsWithDelta($base*5.1*2*4, (float)$this->user('t_novice')['rating'], 0.001);
    }
    public function testReplayCannotRefillOrPlantAndFreshPageCan(): void
    {
        $path=$this->action(); self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND id_plant2=?',[$this->recipe]));
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id DESC LIMIT 3');
        self::db()->query('UPDATE kolhoz_polka2 SET id_plant2=0 WHERE id_user=2');
        $after=$this->user('t_novice');
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
        self::assertSame($after['rubies'],$this->user('t_novice')['rubies']);
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND id_plant2=?',[$this->recipe]));
    }
    public function testChoiceAndRedirectPlantOnce(): void
    {
        $this->setUser('t_novice',['last_plant2'=>0]);
        $page=$this->get('?mycellar&seat_all2',false)['body'];
        preg_match("~href=['\"](\\?mycellar&seat_all2&select=".$this->recipe."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m);
        self::assertSame(200,$this->get($m[1],false)['code']);
        self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND id_plant2=?',[$this->recipe]));
        self::db()->query('UPDATE kolhoz_polka2 SET id_plant2=0 WHERE id_user=2');
        self::assertSame(409,$this->get($m[1],false)['code']);
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND id_plant2=?',[$this->recipe]));
    }
    public function testInsufficientBalanceRollsBackRefillAndAllowsRetry(): void
    {
        $this->dbExec('UPDATE kolhoz_plant2 SET cena=10 WHERE id=?',[$this->recipe]);
        $this->setUser('t_novice',['rubies'=>0]);
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params);
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id DESC LIMIT 3');
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
        self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        $this->setUser('t_novice',['rubies'=>1000]);
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND id_plant2=?',[$this->recipe]));
    }
    public function testFailureRollsBackRefillCostAndClaim(): void
    {
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params); $before=$this->user('t_novice');
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id DESC LIMIT 3');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_cellar_seat_failure BEFORE UPDATE ON kolhoz_polka2 FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
            self::assertSame($before['rubies'],$this->user('t_novice')['rubies']);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_cellar_seat_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
    }
    public function testTwoSessionsCompeteForTheSameReadyPlaces(): void
    {
        $this->dbExec('UPDATE kolhoz_plant2 SET cena=11 WHERE id=?',[$this->recipe]);
        $first=$this->action();
        $jar=tempnam(sys_get_temp_dir(),'bulk-seat-');
        copy($this->jar(),$jar);
        $this->newSession();
        $this->loginAs('t_novice');
        $second=$this->action();
        $before=$this->user('t_novice');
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
        self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND id_plant2=?',[$this->recipe]));
        self::assertSame(40,(int)$before['rubies']-(int)$this->user('t_novice')['rubies']);
    }
}
