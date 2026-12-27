<?php
final class CatReplayTest extends HttpTestCase
{
    public function testFailedRewardRollsBackClaimAndCanBeRetried(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>200,'rating'=>0,'money'=>1000000,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_collective_user WHERE id_user=3');
        $this->loginAs('t_mid');
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params);
        $before=$this->user('t_mid');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_cat_failure BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.rating <> OLD.rating THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            $after=$this->user('t_mid');
            foreach (['money','rubies','rating'] as $field) self::assertSame($before[$field],$after[$field]);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_cat_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertGreaterThan(0,(float)$this->user('t_mid')['rating']);
    }

    public function testOneFeedingCannotReplayAndNewPageCan(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>200,'rating'=>0,'money'=>1000000,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_collective_user WHERE id_user=3');
        $this->loginAs('t_mid');
        $path=$this->action();
        self::assertSame(200,$this->get($path,false)['code']);
        $first=$this->user('t_mid');
        self::assertSame(409,$this->get($path,false)['code']);
        $after=$this->user('t_mid');
        foreach (['money','rubies','rating','time_shmel','time_yastreb','time_drakon','scarecrow_time','vetriak_time','hydropinics_time'] as $field) self::assertSame($first[$field],$after[$field]);
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertGreaterThan((float)$first['rating'],(float)$this->user('t_mid')['rating']);
    }

    public function testDoubleDayMultipliesCompleteAward(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>50, 'rating'=>0, 'money'=>1000000, 'gardener'=>0, 'trofim'=>0, 'workman'=>0, 'time_drakon'=>time()+3600, 'vetriak_time'=>time()+3600, 'expdouble'=>date('D')]);
        self::db()->query('DELETE FROM kolhoz_collective_user WHERE id_user=3');
        $this->loginAs('t_mid');
        $this->get($this->action(),false);
        self::assertSame(4200000, (int)$this->user('t_mid')['rating']);
    }

    private function action(): string
    {
        $page=$this->get('?kot',false)['body'];
        preg_match("~href=['\"](\\?kot&start=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m);
        return $m[1];
    }
}
