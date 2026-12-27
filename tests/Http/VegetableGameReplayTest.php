<?php
final class VegetableGameReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'rubies'=>1000,'puly'=>10,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_novice');
    }

    private function action(string $action): string
    {
        $page=$this->get('?ruletka',false)['body'];
        preg_match("~href=['\"](\\?ruletka&".$action."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m);
        return $m[1];
    }

    public function testViewIsReadOnlyAndAmbiguousRequestDoesNotMutate(): void
    {
        $before=$this->user('t_novice');
        $path=$this->action('go');
        $after=$this->user('t_novice');
        self::assertSame($before['rubies'],$after['rubies']); self::assertSame($before['puly'],$after['puly']);
        parse_str(parse_url($path,PHP_URL_QUERY),$params);
        self::assertSame(400,$this->get($path.'&puly',false)['code']);
        self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        $after=$this->user('t_novice');
        self::assertSame($before['rubies'],$after['rubies']); self::assertSame($before['puly'],$after['puly']);
        self::assertSame(200,$this->get($path,false)['code']);
    }

    public function testPurchaseFailureRollsBackChargeAndClaim(): void
    {
        $path=$this->action('puly'); parse_str(parse_url($path,PHP_URL_QUERY),$params);
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_veg_failure BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.puly <> OLD.puly THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(1000,(int)$this->user('t_novice')['rubies']);
            self::assertSame(10,(int)$this->user('t_novice')['puly']);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_veg_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(975,(int)$this->user('t_novice')['rubies']);
        self::assertSame(110,(int)$this->user('t_novice')['puly']);
    }

    public function testBuyingAndPlayingRejectReplay(): void
    {
        $buy=$this->action('puly');
        self::assertSame(200,$this->get($buy,false)['code']);
        self::assertSame(409,$this->get($buy,false)['code']);
        self::assertSame(975,(int)$this->user('t_novice')['rubies']);
        self::assertSame(110,(int)$this->user('t_novice')['puly']);
        $play=$this->action('go');
        self::assertSame(200,$this->get($play,false)['code']);
        $first=$this->user('t_novice');
        self::assertSame(409,$this->get($play,false)['code']);
        self::assertSame($first['rubies'],$this->user('t_novice')['rubies']);
        self::assertSame($first['puly'],$this->user('t_novice')['puly']);
        self::assertSame(200,$this->get($this->action('go'),false)['code']);
    }
}
