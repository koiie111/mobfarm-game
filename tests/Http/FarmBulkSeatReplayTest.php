<?php
final class FarmBulkSeatReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'money'=>10000,'rating'=>0,'seeder'=>1,'last_plant'=>5,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_ground WHERE id_user=2');
        self::db()->query("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,soil,time,time_water,time_soil) VALUES (2,0,'1','0',0,0,0),(2,0,'1','0',0,0,0)");
        $this->loginAs('t_novice');
    }
    private function action(): string
    {
        $page=$this->get('?myfarm',false)['body'];
        preg_match("~href=['\"](\\?myfarm&seat_all&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m); return $m[1];
    }
    public function testSeedDrillRemovedAfterConfirmationKeepsTheBalance(): void
    {
        $path = $this->action();
        $this->setUser('t_novice', ['seeder' => 0]);
        $before = $this->user('t_novice');
        $this->get($path);
        self::assertSame($before['money'], $this->user('t_novice')['money']);
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant<>0'));
    }

    public function testPlantingAddsBonusesBeforeDoubleDay(): void
    {
        $this->setUser('t_novice', ['scarecrow_time'=>time()+3600, 'vetriak_time'=>time()+3600, 'expdouble'=>date('D')]);
        $base=(float)$this->dbValue('SELECT rating FROM kolhoz_plant WHERE id=5');
        $this->get($this->action(), false);
        self::assertEqualsWithDelta($base*5.1*2*2, (float)$this->user('t_novice')['rating'], 0.001);
    }
    public function testExperienceIsCountedForEveryPlantedBed(): void
    {
        $this->setUser('t_novice', ['expdouble'=>date('D',time()+86400), 'scarecrow_time'=>0, 'vetriak_time'=>0, 'time_drakon'=>0, 'time_shmel'=>0]);
        $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,soil,time,time_water,time_soil) VALUES (2,0,'1','0',0,0,0),(2,0,'1','0',0,0,0)");
        $base=(float)$this->dbValue('SELECT rating FROM kolhoz_plant WHERE id=5');
        $this->get($this->action(),false);
        self::assertEqualsWithDelta($base*1.1*4, (float)$this->user('t_novice')['rating'], 0.001);
    }
    public function testReplayCannotPlantNewlyEmptyBedsAndFreshPageCan(): void
    {
        $path=$this->action();
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(2,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
        $after=$this->user('t_novice');
        self::db()->query('UPDATE kolhoz_ground SET id_plant=0 WHERE id_user=2');
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
        self::assertSame($after['money'],$this->user('t_novice')['money']);
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame(2,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
    }
    public function testChoiceAndRedirectPlantOnce(): void
    {
        $this->setUser('t_novice',['last_plant'=>0]);
        $page=$this->get('?myfarm&seat_all',false)['body'];
        preg_match("~href=['\"](\\?myfarm&seat_all&select=5&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m);
        self::assertSame(200,$this->get($m[1],false)['code']);
        self::assertSame(2,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
        self::db()->query('UPDATE kolhoz_ground SET id_plant=0 WHERE id_user=2');
        self::assertSame(409,$this->get($m[1],false)['code']);
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
    }
    public function testFailureRollsBackPlantingAndClaim(): void
    {
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params); $before=$this->user('t_novice');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_seat_failure BEFORE UPDATE ON kolhoz_ground FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame($before['money'],$this->user('t_novice')['money']);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_seat_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
    }
    public function testTwoSessionsCompeteForTheSameReadyPlaces(): void
    {
        $this->dbExec('UPDATE kolhoz_plant SET cena=11 WHERE id=5');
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
        self::assertSame(2,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
        self::assertSame(20,(int)$before['money']-(int)$this->user('t_novice')['money']);
    }
}
