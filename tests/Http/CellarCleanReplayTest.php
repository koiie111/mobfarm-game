<?php
final class CellarCleanReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'rubies'=>1000,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2');
        for ($i=0;$i<4;$i++) $this->dbExec("INSERT INTO kolhoz_polka2 (id_user,id_plant2,cultivator2) VALUES (2,1,'1')");
        $this->loginAs('t_novice');
    }
    private function action(): string
    {
        $page=$this->get('?mycellar&clean_polks',false)['body'];
        preg_match('~href="(\\?mycellar&clean_polks&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$page,$m);
        self::assertNotEmpty($m); return $m[1];
    }
    public function testReplayCannotRefillOrCleanNewProducts(): void
    {
        $path=$this->action(); self::assertSame(200,$this->get($path,false)['code']);
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id DESC LIMIT 3');
        self::db()->query('UPDATE kolhoz_polka2 SET id_plant2=1 WHERE id_user=2');
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND id_plant2=1'));
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND id_plant2=0'));
    }
    public function testFailureRollsBackRefillAndClaim(): void
    {
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params); $before=$this->user('t_novice');
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id DESC LIMIT 3');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_cellar_clean_failure BEFORE UPDATE ON kolhoz_polka2 FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND id_plant2=1'));
            self::assertSame($before['rubies'],$this->user('t_novice')['rubies']);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_cellar_clean_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND id_plant2=0'));
    }
}
