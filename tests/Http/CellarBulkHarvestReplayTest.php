<?php
final class CellarBulkHarvestReplayTest extends HttpTestCase
{
    private int $recipe;
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'money'=>1000,'rating'=>0,'harvester2'=>1,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2');
        self::db()->query('DELETE FROM kolhoz_market WHERE id_user=2');
        $this->recipe=(int)$this->dbValue('SELECT id FROM kolhoz_plant2 WHERE `count`>0 ORDER BY id LIMIT 1');
        self::assertGreaterThan(0,$this->recipe);
        $this->dbExec("INSERT INTO kolhoz_polka2 (id_user,id_plant2,cultivator2,soil2,time) VALUES (2,?,'1','1',0),(2,0,'1','0',0),(2,0,'1','0',0),(2,0,'1','0',0)",[$this->recipe]);
        $this->loginAs('t_novice');
    }

    private function action(): string
    {
        $page=$this->get('?mycellar',false)['body'];
        preg_match("~href=['\"](\\?mycellar&harvest_all2&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m); return $m[1];
    }

    public function testOldLinkCannotHarvestNewProduct(): void
    {
        $path=$this->action(); self::assertSame(200,$this->get($path,false)['code']);
        $stock=(int)$this->dbValue('SELECT SUM(count) FROM kolhoz_market WHERE id_user=2 AND id_plant2=?',[$this->recipe]);
        self::assertGreaterThan(0,$stock); self::assertSame(409,$this->get($path,false)['code']);
        $this->dbExec("UPDATE kolhoz_polka2 SET id_plant2=?,cultivator2='1',soil2='1',time=0 WHERE id_user=2 ORDER BY id LIMIT 1",[$this->recipe]);
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame($stock,(int)$this->dbValue('SELECT SUM(count) FROM kolhoz_market WHERE id_user=2 AND id_plant2=?',[$this->recipe]));
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND id_plant2=?',[$this->recipe]));
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame($stock*2,(int)$this->dbValue('SELECT SUM(count) FROM kolhoz_market WHERE id_user=2 AND id_plant2=?',[$this->recipe]));
    }

    public function testReplayCannotCreateMissingStarterShelves(): void
    {
        $path=$this->action(); self::assertSame(200,$this->get($path,false)['code']);
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id DESC LIMIT 3');
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
    }

    public function testFailureRollsBackClaimAndProduct(): void
    {
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params);
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id DESC LIMIT 3');
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_cellar_harvest_failure BEFORE UPDATE ON kolhoz_polka2 FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND id_plant2=?',[$this->recipe]));
            self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_market WHERE id_user=2 AND id_plant2=?',[$this->recipe]));
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_cellar_harvest_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND id_plant2=?',[$this->recipe]));
        self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
    }
    public function testUnavailableActionDoesNotInitializeAfterRollback(): void
    {
        $path=$this->action();
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id DESC LIMIT 3');
        $this->setUser('t_novice', ['harvester2'=>0]);
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
    }
}
