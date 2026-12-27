<?php
final class CellarSingleSeatReplayTest extends HttpTestCase
{
    private int $recipe;
    protected function setUp(): void
    {
        self::resetDb(); $this->recipe=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_plant2');
        $this->setUser('t_novice',['level'=>99,'rubies'=>10000,'rating'=>0,'last_plant2'=>$this->recipe,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2');
        for ($i=0;$i<4;$i++) $this->dbExec("INSERT INTO kolhoz_polka2 (id_user,id_plant2,cultivator2,soil2,time) VALUES (2,0,'1','0',0)");
        $this->loginAs('t_novice');
    }
    /** @return list<string> */
    private function actions(): array
    {
        $page=$this->get('?mycellar',false)['body'];
        preg_match_all("~href=['\"](\\?mycellar&seat2=[0-9]+&select=".$this->recipe."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertCount(4,$m[1]); return $m[1];
    }
    public function testReplayCannotRefillOrPlantAnotherShelf(): void
    {
        $paths=$this->actions(); self::assertSame(200,$this->get($paths[0],false)['code']);
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id DESC LIMIT 3');
        self::assertSame(409,$this->get($paths[1],false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND id_plant2=?',[$this->recipe]));
    }
    public function testFortyShelfLinksDoNotInvalidateFirst(): void
    {
        for ($i=0;$i<36;$i++) $this->dbExec("INSERT INTO kolhoz_polka2 (id_user,id_plant2,cultivator2,soil2,time) VALUES (2,0,'1','0',0)");
        $page=$this->get('?mycellar',false)['body'];
        preg_match_all("~href=['\"](\\?mycellar&seat2=[0-9]+&select=".$this->recipe."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertCount(40,$m[1]); self::assertSame(200,$this->get($m[1][0],false)['code']);
        self::assertSame(409,$this->get($m[1][39],false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND id_plant2=?',[$this->recipe]));
    }
    public function testFailureRollsBackRefillCostAndClaim(): void
    {
        $path=$this->actions()[0]; parse_str(parse_url($path,PHP_URL_QUERY),$params); $before=$this->user('t_novice');
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id DESC LIMIT 3');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_cellar_single_seat_failure BEFORE UPDATE ON kolhoz_polka2 FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
            self::assertSame($before['rubies'],$this->user('t_novice')['rubies']);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_cellar_single_seat_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
    }
}
