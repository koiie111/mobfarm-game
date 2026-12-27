<?php
final class FarmSingleHarvestReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'rating'=>0,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_ground WHERE id_user=2');
        self::db()->query('DELETE FROM kolhoz_warehouse WHERE id_user=2');
        for ($i=0;$i<40;$i++) $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,soil,time,time_water,time_soil) VALUES (2,5,'1','1',0,0,0)");
        $this->loginAs('t_novice');
    }
    /** @return list<string> */
    private function actions(): array
    {
        $page=$this->get('?myfarm',false)['body'];
        preg_match_all("~href=['\"](\\?myfarm&harvest=[0-9]+&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertCount(40,$m[1]); return $m[1];
    }
    public function testCohortProtectsOtherBedsAndFreshPageAllowsHarvest(): void
    {
        $paths=$this->actions(); self::assertSame(200,$this->get($paths[0],false)['code']);
        self::assertSame(409,$this->get($paths[1],false)['code']);
        self::assertSame(39,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
        $page=$this->get('?myfarm',false)['body'];
        preg_match("~href=['\"](\\?myfarm&harvest=[0-9]+&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m); self::assertSame(200,$this->get($m[1],false)['code']);
        self::assertSame(38,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
    }
    public function testOtherPlayersBedDoesNotConsumeClaim(): void
    {
        $path=$this->actions()[0];
        self::db()->query("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,soil,time,time_water,time_soil) VALUES (3,5,'1','1',0,0,0)");
        $other=(int)$this->dbValue('SELECT MAX(id) FROM kolhoz_ground WHERE id_user=3');
        $foreign=preg_replace('/harvest=[0-9]+/', 'harvest='.$other, $path);
        self::assertSame(200,$this->get($foreign,false)['code']);
        self::assertSame('5',(string)$this->dbValue('SELECT id_plant FROM kolhoz_ground WHERE id=?',[$other]));
        self::assertSame(200,$this->get($path,false)['code']);
    }
    public function testFailureRollsBackHarvestAndClaim(): void
    {
        $path=$this->actions()[0]; parse_str(parse_url($path,PHP_URL_QUERY),$params);
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_single_harvest_failure BEFORE UPDATE ON kolhoz_ground FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(40,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user=2'));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_single_harvest_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
    }
}
