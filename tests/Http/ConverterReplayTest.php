<?php
final class ConverterReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['money'=>10000,'rubies'=>20,'time_obmen'=>time()-200000]);
        $this->loginAs('t_novice');
    }

    private function action(string $kind): string
    {
        $page=$this->get('?converter')['body'];
        preg_match("~href=['\"](\\?converter&".$kind."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m);
        return $m[1];
    }

    public function testReplayAndNewPageInBothDirections(): void
    {
        $path=$this->action('money_one');
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame(12000,(int)$this->user('t_novice')['money']);
        self::assertSame(19,(int)$this->user('t_novice')['rubies']);
        self::assertSame(200,$this->get($this->action('money_one'),false)['code']);
        self::assertSame(14000,(int)$this->user('t_novice')['money']);
        $path=$this->action('one');
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame(13000,(int)$this->user('t_novice')['money']);
        self::assertSame(19,(int)$this->user('t_novice')['rubies']);
    }

    public function testCompoundActionStopsBeforeClaimAndBalance(): void
    {
        $path=$this->action('money_one');
        self::assertSame(400,$this->get($path.'&one',false)['code']);
        self::assertSame(10000,(int)$this->user('t_novice')['money']);
        self::assertSame(20,(int)$this->user('t_novice')['rubies']);
        self::assertSame(200,$this->get($path,false)['code']);
    }

    public function testInsufficientFundsDoesNotCommitClaim(): void
    {
        $path=$this->action('money_all'); parse_str(parse_url($path,PHP_URL_QUERY),$query);
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$query['once'])]));
        self::assertSame(10000,(int)$this->user('t_novice')['money']);
        self::assertSame(20,(int)$this->user('t_novice')['rubies']);
    }
}
