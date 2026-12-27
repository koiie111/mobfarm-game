<?php
final class FarmSingleCultivateReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'rating'=>0,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_ground WHERE id_user=2');
        for ($i=0;$i<40;$i++) $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,soil,time,time_water,time_soil) VALUES (2,0,'0','0',?,0,?)",[0,0]);
        $this->loginAs('t_novice');
    }
    /** @return list<string> */
    private function actions(): array
    {
        $page=$this->get('?myfarm',false)['body'];
        preg_match_all("~href=['\"](\\?myfarm&cultivator=[0-9]+&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertCount(40,$m[1]); return $m[1];
    }
    public function testExperienceAddsScarecrowAndWindmillBeforeDoubleDay(): void
    {
        $this->setUser('t_novice', ['scarecrow_time'=>time()+3600, 'vetriak_time'=>time()+3600, 'expdouble'=>date('D'), 'cultivator'=>0]);
        $paths=$this->actions();
        $this->get($paths[0],false);
        self::assertSame(10, (int)$this->user('t_novice')['rating']);
    }
    public function testCohortKeepsFirstOfFortyLinksValidAndPreventsReplay(): void
    {
        $paths=$this->actions();
        self::assertSame(200,$this->get($paths[0],false)['code']);
        self::assertSame(409,$this->get($paths[1],false)['code']);
        self::assertSame(1,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND cultivator='1'"));
        self::assertSame(200,$this->get($this->actionsAfterOne(),false)['code']);
        self::assertSame(2,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND cultivator='1'"));
    }
    private function actionsAfterOne(): string
    {
        $page=$this->get('?myfarm',false)['body'];
        preg_match("~href=['\"](\\?myfarm&cultivator=[0-9]+&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m); return $m[1];
    }
    public function testOtherPlayersGroundDoesNotConsumeClaim(): void
    {
        $path=$this->actions()[0];
        self::db()->query("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,soil,time,time_water,time_soil) VALUES (3,0,'0','0',0,0,0)");
        $other=(int)$this->dbValue('SELECT MAX(id) FROM kolhoz_ground WHERE id_user=3');
        $foreign=preg_replace('/cultivator=[0-9]+/', 'cultivator='.$other, $path);
        self::assertSame(200,$this->get($foreign,false)['code']);
        self::assertSame('0',(string)$this->dbValue('SELECT cultivator FROM kolhoz_ground WHERE id=?',[$other]));
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND cultivator='1'"));
    }
    public function testFailureRollsBackCultivationAndClaim(): void
    {
        $path=$this->actions()[0]; parse_str(parse_url($path,PHP_URL_QUERY),$params); $before=$this->user('t_novice');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_single_cultivate_failure BEFORE UPDATE ON kolhoz_ground FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame($before['rating'],$this->user('t_novice')['rating']);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_single_cultivate_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
    }
}
