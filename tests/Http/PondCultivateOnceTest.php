<?php
final class PondCultivateOnceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>99,'cultivator_f'=>1,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_ground_f WHERE id_user=3');
        for ($i=0;$i<4;$i++) $this->dbExec("INSERT INTO kolhoz_ground_f (id_user,id_plant,cultivator,soil,time) VALUES (3,0,'0','0',0)");
        $this->loginAs('t_mid');
    }
    private function action(bool $bulk): string
    {
        $page=$this->get('?f_myfarm',false)['body'];
        $key=$bulk ? 'cultivator_all' : 'cultivator=[0-9]+';
        preg_match("~href=['\"](\\?f_myfarm&$key&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$matches);
        self::assertNotEmpty($matches);
        return $matches[1];
    }
    public function testSingleAndBulkCleanFromPage(): void
    {
        self::assertSame(200,$this->get($this->action(false),false)['code']);
        self::assertSame(3,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND cultivator='0'"));
        self::assertSame(200,$this->get($this->action(true),false)['code']);
        self::assertSame(0,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND cultivator='0'"));
    }
    public function testFailureAllowsRetry(): void
    {
        $path=$this->action(true);
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_pond_cultivate_failure BEFORE UPDATE ON kolhoz_ground_f FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(4,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND cultivator='0'"));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_pond_cultivate_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(0,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND cultivator='0'"));
    }
}
