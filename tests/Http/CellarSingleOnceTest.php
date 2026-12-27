<?php
final class CellarSingleOnceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>99,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $recipe=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_plant2');
        $this->dbExec("UPDATE kolhoz_polka2 SET id_plant2=?, time=0 WHERE id=1 AND id_user=3",[$recipe]);
        $this->dbExec("UPDATE kolhoz_polka2 SET id_plant2=0, cultivator2='0', time=0 WHERE id=2 AND id_user=3");
        $this->loginAs('t_mid');
    }
    private function action(string $key,int $id): string
    {
        $page=$this->get('?mycellar',false)['body'];
        preg_match("~href=['\"](\\?mycellar&".$key.'='.$id."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }
    public function testNormalHarvestAndCleaning(): void
    {
        self::assertSame(200,$this->get($this->action('harvest2',1),false)['code']);
        self::assertSame(0,(int)$this->dbValue('SELECT id_plant2 FROM kolhoz_polka2 WHERE id=1'));
        self::assertSame(200,$this->get($this->action('cultivator2',2),false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT cultivator2 FROM kolhoz_polka2 WHERE id=2'));
    }
    public function testFailureAllowsRetry(): void
    {
        $path=$this->action('harvest2',1);
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_cellar_single_failure BEFORE UPDATE ON kolhoz_polka2 FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertGreaterThan(0,(int)$this->dbValue('SELECT id_plant2 FROM kolhoz_polka2 WHERE id=1'));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_cellar_single_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(0,(int)$this->dbValue('SELECT id_plant2 FROM kolhoz_polka2 WHERE id=1'));
    }
}
