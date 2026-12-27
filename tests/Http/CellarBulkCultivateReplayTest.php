<?php
final class CellarBulkCultivateReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'money'=>1000,'rating'=>0,'cultivator2'=>1,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2');
        for ($i=0;$i<4;$i++) $this->dbExec("INSERT INTO kolhoz_polka2 (id_user,id_plant2,cultivator2,soil2,time) VALUES (2,0,'0','0',0)");
        $this->loginAs('t_novice');
    }

    private function action(): string
    {
        $page=$this->get('?mycellar',false)['body'];
        preg_match("~href=['\"](\\?mycellar&cultivator_all2&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m); return $m[1];
    }

    public function testMassExperienceAddsBonusesBeforeDoubleDay(): void
    {
        $this->setUser('t_novice', ['scarecrow_time'=>time()+3600, 'vetriak_time'=>time()+3600, 'expdouble'=>date('D')]);
        $this->get($this->action(),false);
        self::assertSame(40, (int)$this->user('t_novice')['rating']);
    }

    public function testReplayCannotCreateOrCleanNewShelf(): void
    {
        $path=$this->action(); self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(4,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND cultivator2='1'"));
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id DESC LIMIT 3');
        self::db()->query("UPDATE kolhoz_polka2 SET cultivator2='0' WHERE id_user=2");
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
        self::assertSame(1,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND cultivator2='0'"));
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame(4,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND cultivator2='1'"));
    }

    public function testFailureRollsBackInitializationAndClaim(): void
    {
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params); $before=$this->user('t_novice');
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id DESC LIMIT 3');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_cellar_cultivate_failure BEFORE UPDATE ON kolhoz_polka2 FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
            self::assertSame(1,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND cultivator2='0'"));
            self::assertSame($before['rating'],$this->user('t_novice')['rating']);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_cellar_cultivate_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(4,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND cultivator2='1'"));
    }
    public function testUnavailableActionDoesNotInitializeAfterRollback(): void
    {
        $path=$this->action();
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id DESC LIMIT 3');
        $this->setUser('t_novice', ['cultivator2'=>0]);
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
    }
}
