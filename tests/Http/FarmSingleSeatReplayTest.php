<?php
final class FarmSingleSeatReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'money'=>10000,'rating'=>0,'last_plant'=>5,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_ground WHERE id_user=2');
        for ($i=0;$i<40;$i++) $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,soil,time,time_water,time_soil) VALUES (2,0,'1','0',0,0,0)");
        $this->loginAs('t_novice');
    }
    /** @return list<string> */
    private function actions(): array
    {
        $page=$this->get('?myfarm',false)['body'];
        preg_match_all("~href=['\"](\\?myfarm&seat=[0-9]+&select=5&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertCount(40,$m[1]); return $m[1];
    }
    public function testSelectionAndPlantingUseMatchingLaboratoryColumn(): void
    {
        $this->setUser('t_novice', ['expdouble'=>date('D',time()+86400), 'seeder'=>0, 'time_drakon'=>0, 'scarecrow_time'=>0, 'vetriak_time'=>0, 'time_shmel'=>0]);
        foreach (['kolhoz_lab_o','kolhoz_lab_t'] as $table) {
            $this->dbExec("DELETE FROM `$table` WHERE id_user=2");
            $this->dbExec("INSERT INTO `$table` (id_user, `5`, `6`) VALUES (2,2,17)");
        }
        $bed=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_ground WHERE id_user=2');
        $base=(float)$this->dbValue('SELECT rating FROM kolhoz_plant WHERE id=5');
        $page=$this->get('?myfarm&seat='.$bed,false)['body'];
        self::assertStringContainsString('<span>'.(int)floor($base*1.1).'</span>', $page);
        preg_match("~href=['\"](\\?myfarm&seat=".$bed."&select=5&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        $this->get($match[1],false);
        self::assertEqualsWithDelta($base*1.1, (float)$this->user('t_novice')['rating'], 0.001);
    }
    public function testLargeLaboratoryBonusPreservesExactExperience(): void
    {
        $this->setUser('t_novice', ['expdouble'=>date('D',time()+86400), 'seeder'=>0, 'time_drakon'=>0, 'scarecrow_time'=>0, 'vetriak_time'=>0, 'time_shmel'=>0]);
        $this->dbExec('DELETE FROM kolhoz_lab_o WHERE id_user=2');
        $this->dbExec('INSERT INTO kolhoz_lab_o (id_user, `5`) VALUES (2, ?)', ['9007199254740993']);
        $this->dbExec('UPDATE kolhoz_plant SET rating=100 WHERE id=5');
        $paths=$this->actions();
        $this->get($paths[0],false);
        self::assertSame('45035996273705065', test_amount($this->user('t_novice')['rating']));
    }
    public function testCohortProtectsBedsAndNewPageAllowsPlanting(): void
    {
        $paths=$this->actions(); self::assertSame(200,$this->get($paths[0],false)['code']);
        self::assertSame(409,$this->get($paths[1],false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
        $page=$this->get('?myfarm',false)['body'];
        preg_match("~href=['\"](\\?myfarm&seat=[0-9]+&select=5&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m); self::assertSame(200,$this->get($m[1],false)['code']);
        self::assertSame(2,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
    }
    public function testOtherPlayersBedDoesNotConsumeClaim(): void
    {
        $path=$this->actions()[0];
        self::db()->query("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,soil,time,time_water,time_soil) VALUES (3,0,'1','0',0,0,0)");
        $other=(int)$this->dbValue('SELECT MAX(id) FROM kolhoz_ground WHERE id_user=3');
        $foreign=preg_replace('/seat=[0-9]+/', 'seat='.$other, $path);
        self::assertSame(200,$this->get($foreign,false)['code']);
        self::assertSame('0',(string)$this->dbValue('SELECT id_plant FROM kolhoz_ground WHERE id=?',[$other]));
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
    }
    public function testInsufficientBalanceAllowsRetry(): void
    {
        self::db()->query('UPDATE kolhoz_plant SET cena=10 WHERE id=5');
        $this->setUser('t_novice',['money'=>0]); $path=$this->actions()[0];
        parse_str(parse_url($path,PHP_URL_QUERY),$params);
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        $this->setUser('t_novice',['money'=>1000]); self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
    }
    public function testFailureRollsBackCostAndClaim(): void
    {
        $path=$this->actions()[0]; parse_str(parse_url($path,PHP_URL_QUERY),$params); $before=$this->user('t_novice');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_single_seat_failure BEFORE UPDATE ON kolhoz_ground FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame($before['money'],$this->user('t_novice')['money']);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_single_seat_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
    }
}
