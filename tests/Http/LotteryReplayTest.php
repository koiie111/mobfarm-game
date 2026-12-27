<?php
final class LotteryReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>200,'rating'=>0,'money'=>100000000,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_collective_user WHERE id_user=3');
        $this->loginAs('t_mid');
    }

    private function ticket(): string
    {
        $page=$this->get('?lottery',false)['body'];
        preg_match("~href=['\"](\\?lottery&start=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m);
        return $m[1];
    }

    public function testFailedDrawRollsBackClaimAndCanBeRetried(): void
    {
        $this->setUser('t_mid',['lot_time2'=>0]);
        $path=$this->ticket(); parse_str(parse_url($path,PHP_URL_QUERY),$params);
        $before=$this->user('t_mid');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_lottery_failure BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.lot_time2 <> OLD.lot_time2 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            $after=$this->user('t_mid');
            foreach (['money','rubies','rating','lot_time2'] as $field) self::assertSame($before[$field],$after[$field]);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_lottery_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(80000000,(int)$this->user('t_mid')['money']);
    }

    public function testOneTicketCannotDrawTwiceButNewPageCan(): void
    {
        $path=$this->ticket();
        $response=$this->get($path,false);
        self::assertSame(200,$response['code']);
        self::assertStringContainsString('Ваш выигрыш',$response['body']);
        $first=$this->user('t_mid');
        self::assertSame(80000000,(int)$first['money']);
        $counts=[]; foreach (['kolhoz_ground','kolhoz_petground','kolhoz_lottery'] as $table) $counts[$table]=(int)$this->dbValue("SELECT COUNT(*) FROM `$table`");
        self::assertSame(409,$this->get($path,false)['code']);
        $after=$this->user('t_mid');
        foreach (['money','rubies','rating','lot_time2'] as $field) self::assertSame($first[$field],$after[$field]);
        foreach ($counts as $table=>$count) self::assertSame($count,(int)$this->dbValue("SELECT COUNT(*) FROM `$table`"));
        self::assertSame(200,$this->get($this->ticket(),false)['code']);
        self::assertSame(60000000,(int)$this->user('t_mid')['money']);
    }
}
