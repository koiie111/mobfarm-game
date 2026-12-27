<?php
final class FarmBulkWaterReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'money'=>1000,'rating'=>0,'irregate'=>1,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_ground WHERE id_user=2');
        $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,soil,time,time_water,time_soil) VALUES (2,5,'1','1',?,0,?),(2,5,'1','1',?,0,?)",[time()+3600,time()+3600,time()+3600,time()+3600]);
        $this->loginAs('t_novice');
    }

    private function action(): string
    {
        $page=$this->get('?myfarm',false)['body'];
        preg_match("~href=['\"](\\?myfarm&water_all&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m); return $m[1];
    }

    public function testOldLinkCannotWaterNewlyReadyGrounds(): void
    {
        $path=$this->action(); self::assertSame(200,$this->get($path,false)['code']);
        $first=$this->user('t_novice');
        self::assertSame(2,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND time_water>0'));
        self::assertSame(409,$this->get($path,false)['code']);
        self::db()->query('UPDATE kolhoz_ground SET time_water=0 WHERE id_user=2');
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame(2,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND time_water=0'));
        self::assertSame($first['rating'],$this->user('t_novice')['rating']);
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame(2,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND time_water>0'));
    }

    public function testFailureRollsBackWateringAndClaim(): void
    {
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params); $before=$this->user('t_novice');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_water_failure BEFORE UPDATE ON kolhoz_ground FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(2,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND time_water=0'));
            self::assertSame($before['rating'],$this->user('t_novice')['rating']);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_water_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(2,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND time_water>0'));
    }
}
