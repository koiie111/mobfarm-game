<?php
final class ShootingReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'rubies'=>1000,'cherv'=>10,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_novice');
    }

    private function action(string $action): string
    {
        $page=$this->get('?rib',false)['body'];
        preg_match("~href=['\"](\\?rib&".$action."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m);
        return $m[1];
    }

    public function testViewAndAmbiguousActionAreReadOnly(): void
    {
        $before=$this->user('t_novice'); $path=$this->action('go');
        self::assertSame($before['rubies'],$this->user('t_novice')['rubies']);
        self::assertSame($before['cherv'],$this->user('t_novice')['cherv']);
        parse_str(parse_url($path,PHP_URL_QUERY),$params);
        self::assertSame(400,$this->get($path.'&cherv',false)['code']);
        self::assertSame($before['rubies'],$this->user('t_novice')['rubies']);
        self::assertSame($before['cherv'],$this->user('t_novice')['cherv']);
        self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        self::assertSame(200,$this->get($path,false)['code']);
    }

    public function testFailedPurchaseRollsBackPaymentAndClaim(): void
    {
        $path=$this->action('cherv'); parse_str(parse_url($path,PHP_URL_QUERY),$params);
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_shoot_failure BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.cherv <> OLD.cherv THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(1000,(int)$this->user('t_novice')['rubies']); self::assertSame(10,(int)$this->user('t_novice')['cherv']);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_shoot_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(985,(int)$this->user('t_novice')['rubies']); self::assertSame(25,(int)$this->user('t_novice')['cherv']);
    }

    public function testPurchaseAndShotCannotReplay(): void
    {
        $buy=$this->action('cherv');
        self::assertSame(200,$this->get($buy,false)['code']); self::assertSame(409,$this->get($buy,false)['code']);
        self::assertSame(985,(int)$this->user('t_novice')['rubies']); self::assertSame(25,(int)$this->user('t_novice')['cherv']);
        $shot=$this->action('go'); self::assertSame(200,$this->get($shot,false)['code']);
        $after=$this->user('t_novice'); self::assertSame(409,$this->get($shot,false)['code']);
        self::assertSame($after['rubies'],$this->user('t_novice')['rubies']); self::assertSame($after['cherv'],$this->user('t_novice')['cherv']);
        self::assertSame(200,$this->get($this->action('go'),false)['code']);
    }
}
