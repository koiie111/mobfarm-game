<?php
final class CellarShelfPurchaseReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'rubies'=>10000,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2');
        for ($i=0;$i<4;$i++) $this->dbExec("INSERT INTO kolhoz_polka2 (id_user,cultivator2) VALUES (2,'1')");
        $this->loginAs('t_novice');
    }
    private function action(): string
    {
        $page=$this->get('?mycellar&new_polka2',false)['body'];
        preg_match('~href="(\\?mycellar&new_polka2&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$page,$m);
        self::assertNotEmpty($m); return $m[1];
    }
    public function testReplayCannotRefillOrBuyAgain(): void
    {
        $path=$this->action(); self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(5,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id DESC LIMIT 4');
        $after=$this->user('t_novice'); self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
        self::assertSame($after['rubies'],$this->user('t_novice')['rubies']);
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame(5,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
    }
    public function testInsufficientBalanceRollsBackRefillAndAllowsRetry(): void
    {
        $this->setUser('t_novice',['rubies'=>0]); $path=$this->action();
        parse_str(parse_url($path,PHP_URL_QUERY),$params);
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id DESC LIMIT 3');
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
        self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        $this->setUser('t_novice',['rubies'=>1000]); self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(5,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
    }
    public function testFailureRollsBackRefillCostAndClaim(): void
    {
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params); $before=$this->user('t_novice');
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id DESC LIMIT 3');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_shelf_buy_failure BEFORE INSERT ON kolhoz_polka2 FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
            self::assertSame($before['rubies'],$this->user('t_novice')['rubies']);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_shelf_buy_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(5,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
    }
}
