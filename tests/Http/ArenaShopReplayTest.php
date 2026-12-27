<?php
final class ArenaShopReplayTest extends HttpTestCase
{
    public function testEmptyLotIsHiddenAndStaleLinkCannotSpendRubies(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'rubies'=>100000]);
        $this->loginAs('t_novice');
        $path=$this->action();
        parse_str(parse_url($path, PHP_URL_QUERY), $params);
        $pid=(int)$params['select'];
        $this->dbExec('UPDATE kolhoz_plant SET `count`=0 WHERE id=?', [$pid]);
        $stock='SELECT COALESCE(SUM(`count`),0) FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=?';
        $before=$this->dbValue($stock, [$pid]);
        $balance=$this->user('t_novice')['rubies'];
        $page=$this->get('?bbp', false);
        self::assertSame(200, $page['code']);
        self::assertStringNotContainsString('?bbp&select='.$pid.'&', $page['body']);
        self::assertSame(409, $this->get($path, false)['code']);
        self::assertSame($balance, $this->user('t_novice')['rubies']);
        self::assertSame($before, $this->dbValue($stock, [$pid]));
    }

    public function testReplayAndAnotherPage(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'rubies'=>100000]);
        $this->loginAs('t_novice'); $u=$this->user('t_novice');
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params);
        $pid=(int)$params['select'];
        $before=(int)$this->dbValue("SELECT COALESCE(SUM(count),0) FROM kolhoz_warehouse WHERE id_user=? AND id_plant=? AND arena='0'",[$u['id'],$pid]);
        self::assertSame(200,$this->get($path,false)['code']);
        $balance=$this->user('t_novice')['rubies'];
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame($balance,$this->user('t_novice')['rubies']);
        self::assertSame($before+300,(int)$this->dbValue("SELECT COALESCE(SUM(count),0) FROM kolhoz_warehouse WHERE id_user=? AND id_plant=? AND arena='0'",[$u['id'],$pid]));
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame($before+600,(int)$this->dbValue("SELECT COALESCE(SUM(count),0) FROM kolhoz_warehouse WHERE id_user=? AND id_plant=? AND arena='0'",[$u['id'],$pid]));
    }

    public function testSqlFailureRollsBackChargeStockAndClaim(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'rubies'=>100000]);
        $this->loginAs('t_novice');
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params);
        $pid=(int)$params['select'];
        $this->dbExec("DELETE FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=? AND arena='0'",[$pid]);
        $this->dbExec('UPDATE kolhoz_plant SET money=100,count=1 WHERE id=?',[$pid]);
        $balance=$this->user('t_novice')['rubies'];
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_reject_arena_stock BEFORE INSERT ON kolhoz_warehouse FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame($balance,$this->user('t_novice')['rubies']);
            self::assertSame('0',(string)$this->dbValue("SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=? AND arena='0'",[$pid]));
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_reject_arena_stock'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertLessThan((float)$balance,(float)$this->user('t_novice')['rubies']);
        self::assertSame('300',(string)$this->dbValue("SELECT count FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=? AND arena='0'",[$pid]));
    }

    private function action(): string
    {
        $page=$this->get('?bbp',false)['body'];
        preg_match("~href=['\"](\\?bbp&select=\\d+&page=\\d+&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m);
        return $m[1];
    }
}
