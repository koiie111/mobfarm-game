<?php
final class FarmCleanReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'rubies'=>1000,'time_cp'=>time()+3600,'count_cp'=>2,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('UPDATE kolhoz_ground SET id_plant=5 WHERE id_user=2');
        $this->loginAs('t_novice');
    }
    private function action(): string
    {
        $page=$this->get('?myfarm&clean_grounds',false)['body'];
        preg_match('~href="(\\?myfarm&clean_grounds&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$page,$m);
        self::assertNotEmpty($m); return $m[1];
    }
    public function testReplayCannotCleanAgainOrChargeAndNewConfirmationWorks(): void
    {
        $path=$this->action(); self::assertSame(200,$this->get($path,false)['code']); $after=$this->user('t_novice');
        self::db()->query('UPDATE kolhoz_ground SET id_plant=5 WHERE id_user=2');
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertGreaterThan(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
        self::assertSame($after['rubies'],$this->user('t_novice')['rubies']);
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
    }
    public function testInsufficientBalanceAllowsRetry(): void
    {
        $this->setUser('t_novice',['rubies'=>0]); $path=$this->action();
        parse_str(parse_url($path,PHP_URL_QUERY),$params);
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertGreaterThan(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
        self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        $this->setUser('t_novice',['rubies'=>1000]); self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
    }
    public function testFailureRollsBackGroundsCostAndClaim(): void
    {
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params); $before=$this->user('t_novice');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_clean_failure BEFORE UPDATE ON kolhoz_ground FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertGreaterThan(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2 AND id_plant=5'));
            self::assertSame($before['rubies'],$this->user('t_novice')['rubies']);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_clean_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
    }
}
