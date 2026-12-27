<?php
final class PondHarvestOnceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $fish=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_fish');
        $this->setUser('t_mid',['level'=>99,'harvester_f'=>1,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_ground_f WHERE id_user=3');
        self::db()->query('DELETE FROM kolhoz_warehouse WHERE id_user=3');
        for ($i=0;$i<4;$i++) $this->dbExec("INSERT INTO kolhoz_ground_f (id_user,id_plant,cultivator,soil,time) VALUES (3,?,'1','1',0)",[$fish]);
        $this->loginAs('t_mid');
    }
    private function action(bool $bulk): string
    {
        $page=$this->get('?f_myfarm',false)['body'];
        $key=$bulk ? 'harvest_all' : 'harvest=[0-9]+';
        preg_match("~href=['\"](\\?f_myfarm&$key&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$matches);
        self::assertNotEmpty($matches);
        return $matches[1];
    }
    public function testSingleAndBulkHarvestFromPage(): void
    {
        self::assertSame(200,$this->get($this->action(false),false)['code']);
        self::assertSame(3,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant<>0'));
        self::assertSame(200,$this->get($this->action(true),false)['code']);
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant<>0'));
        self::assertGreaterThan(0,(int)$this->dbValue('SELECT COALESCE(SUM(count),0) FROM kolhoz_warehouse WHERE id_user=3 AND fish=1'));
    }
    public function testFailureRestoresClaimAndAllowsRetry(): void
    {
        $path=$this->action(true);
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_pond_harvest_failure BEFORE UPDATE ON kolhoz_ground_f FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"),self::db()->error);
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant<>0'));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_pond_harvest_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant<>0'));
    }
}
