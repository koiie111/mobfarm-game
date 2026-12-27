<?php
final class FarmBulkCultivateReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'money'=>1000,'rating'=>0,'cultivator'=>1,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_ground WHERE id_user=2');
        for ($i=0;$i<40;$i++) $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,soil,time,time_water,time_soil) VALUES (2,0,'0','0',0,0,0)");
        $this->loginAs('t_novice');
    }

    private function action(): string
    {
        $page=$this->get('?myfarm',false)['body'];
        preg_match("~href=['\"](\\?myfarm&cultivator_all&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m);
        self::assertGreaterThanOrEqual(40,substr_count($page,'?myfarm&cultivator='));
        return $m[1];
    }

    public function testMassExperienceAddsBonusesBeforeDoubleDay(): void
    {
        $this->setUser('t_novice', ['scarecrow_time'=>time()+3600, 'vetriak_time'=>time()+3600, 'expdouble'=>date('D')]);
        $this->get($this->action(),false);
        self::assertSame(416, (int)$this->user('t_novice')['rating']);
    }

    public function testFortyGroundsAndNewGroundAfterReplay(): void
    {
        $path=$this->action();
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(40,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND cultivator='1'"));
        self::assertSame(409,$this->get($path,false)['code']);
        self::db()->query("UPDATE kolhoz_ground SET cultivator='0' WHERE id_user=2 LIMIT 1");
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND cultivator='0'"));
        $page=$this->get('?myfarm',false)['body'];
        preg_match("~href=['\"](\\?myfarm&cultivator_all&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m); self::assertSame(200,$this->get($m[1],false)['code']);
        self::assertSame(40,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND cultivator='1'"));
    }

    public function testFailureRollsBackClaimAndGrounds(): void
    {
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params); $before=$this->user('t_novice');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_cultivate_failure BEFORE UPDATE ON kolhoz_ground FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(40,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND cultivator='0'"));
            self::assertSame($before['rating'],$this->user('t_novice')['rating']);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_cultivate_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(40,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND cultivator='1'"));
    }
}
