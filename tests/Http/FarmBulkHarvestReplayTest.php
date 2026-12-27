<?php
final class FarmBulkHarvestReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'money'=>1000,'rating'=>0,'harvester'=>1,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_ground WHERE id_user=2');
        self::db()->query('DELETE FROM kolhoz_warehouse WHERE id_user=2');
        $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,soil,time,time_water,time_soil) VALUES (2,5,'1','1',0,0,0)");
        $this->loginAs('t_novice');
    }

    private function action(): string
    {
        $page=$this->get('?myfarm',false)['body'];
        preg_match("~href=['\"](\\?myfarm&harvest_all&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m);
        return $m[1];
    }

    public function testOldLinkCannotHarvestNewCrop(): void
    {
        $path=$this->action();
        self::assertSame(200,$this->get($path,false)['code']);
        $stock=(int)$this->dbValue('SELECT SUM(count) FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=5');
        self::assertGreaterThan(0,$stock);
        self::assertSame(409,$this->get($path,false)['code']);
        $this->dbExec("UPDATE kolhoz_ground SET id_plant=5,cultivator='1',soil='1',time=0 WHERE id_user=2");
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame($stock,(int)$this->dbValue('SELECT SUM(count) FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=5'));
        self::assertSame(5,(int)$this->dbValue('SELECT id_plant FROM kolhoz_ground WHERE id_user=2'));
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame($stock*2,(int)$this->dbValue('SELECT SUM(count) FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=5'));
    }

    public function testFailureRollsBackClaimAndHarvest(): void
    {
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params);
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_harvest_failure BEFORE UPDATE ON kolhoz_ground FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(5,(int)$this->dbValue('SELECT id_plant FROM kolhoz_ground WHERE id_user=2'));
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=5'));
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_harvest_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(0,(int)$this->dbValue('SELECT id_plant FROM kolhoz_ground WHERE id_user=2'));
    }
}
