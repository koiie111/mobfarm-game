<?php
final class MazeReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'rubies'=>1000,'pulym'=>10,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_novice');
    }

    private function action(string $action): string
    {
        $page=$this->get('?ruletkam',false)['body'];
        preg_match("~href=['\"](\\?ruletkam&".$action."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m);
        return $m[1];
    }

    public function testViewAndAmbiguousActionAreReadOnly(): void
    {
        $before=$this->user('t_novice'); $path=$this->action('go');
        self::assertSame($before['rubies'],$this->user('t_novice')['rubies']); self::assertSame($before['pulym'],$this->user('t_novice')['pulym']);
        parse_str(parse_url($path,PHP_URL_QUERY),$params);
        self::assertSame(400,$this->get($path.'&pulym',false)['code']);
        self::assertSame($before['rubies'],$this->user('t_novice')['rubies']); self::assertSame($before['pulym'],$this->user('t_novice')['pulym']);
        self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        self::assertSame(200,$this->get($path,false)['code']);
    }

    public function testFailedPurchaseRollsBackPaymentAndClaim(): void
    {
        $path=$this->action('pulym'); parse_str(parse_url($path,PHP_URL_QUERY),$params);
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_maze_failure BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.pulym <> OLD.pulym THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(1000,(int)$this->user('t_novice')['rubies']); self::assertSame(10,(int)$this->user('t_novice')['pulym']);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_maze_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(999,(int)$this->user('t_novice')['rubies']); self::assertSame(11,(int)$this->user('t_novice')['pulym']);
    }

    public function testPurchaseAndDifferentDirectionsCannotReplay(): void
    {
        $buy=$this->action('pulym');
        self::assertSame(200,$this->get($buy,false)['code']); self::assertSame(409,$this->get($buy,false)['code']);
        self::assertSame(999,(int)$this->user('t_novice')['rubies']); self::assertSame(11,(int)$this->user('t_novice')['pulym']);
        $play=$this->action('go'); $response=$this->get($play,false);
        self::assertSame(200,$response['code']);
        preg_match_all("~href=['\"](\\?ruletkam&go(?:&reflesh(?:&[13])?)?&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$response['body'],$links);
        self::assertCount(4,$links[1]);
        $after=$this->user('t_novice'); self::assertSame(409,$this->get($play,false)['code']);
        self::assertSame($after['rubies'],$this->user('t_novice')['rubies']); self::assertSame($after['pulym'],$this->user('t_novice')['pulym']);
        self::assertSame(200,$this->get($links[1][1],false)['code']);
        self::assertSame(409,$this->get($links[1][2],false)['code']);
    }
}
