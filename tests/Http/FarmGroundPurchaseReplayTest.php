<?php
final class FarmGroundPurchaseReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'rubies'=>10000,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_novice');
    }
    private function action(): string
    {
        $page=$this->get('?myfarm&new_ground',false)['body'];
        preg_match('~href="(\\?myfarm&new_ground&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$page,$m);
        self::assertNotEmpty($m); return $m[1];
    }
    public function testOldConfirmationCannotBuyPastVisibleLimit(): void
    {
        $path=$this->action();
        for ($i=2; $i<40; ++$i) $this->dbExec('INSERT INTO kolhoz_ground (id_user) VALUES (2)');
        $before=$this->user('t_novice')['rubies'];
        foreach ([40,41] as $count) {
            if ($count===41) $this->dbExec('INSERT INTO kolhoz_ground (id_user) VALUES (2)');
            $this->get($path,false);
            self::assertSame($count, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2'));
            self::assertSame($before, $this->user('t_novice')['rubies']);
            self::assertStringNotContainsString('myfarm&new_ground&ok', $this->get('?myfarm&new_ground',false)['body']);
        }
    }

    public function testReplayDoesNotBuyTwiceAndNewConfirmationWorks(): void
    {
        $path=$this->action(); $before=(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2');
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame($before+1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2'));
        $after=$this->user('t_novice'); self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame($before+1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2'));
        self::assertSame($after['rubies'],$this->user('t_novice')['rubies']);
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame($before+2,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2'));
    }
    public function testInsufficientBalanceAllowsRetryOfConfirmation(): void
    {
        self::db()->query('INSERT INTO kolhoz_ground (id_user) VALUES (2),(2)');
        $this->setUser('t_novice',['rubies'=>0]); $before=(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2');
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params);
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame($before,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2'));
        self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        $this->setUser('t_novice',['rubies'=>1000]); self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame($before+1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2'));
    }
    public function testFailureRollsBackCostAndClaim(): void
    {
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params); $before=$this->user('t_novice');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_ground_buy_failure BEFORE INSERT ON kolhoz_ground FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame($before['rubies'],$this->user('t_novice')['rubies']);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_ground_buy_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
    }
}
