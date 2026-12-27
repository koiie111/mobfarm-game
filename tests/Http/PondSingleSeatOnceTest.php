<?php
final class PondSingleSeatOnceTest extends HttpTestCase
{
    private int $fish;
    protected function setUp(): void
    {
        self::resetDb();
        $this->fish=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_fish');
        $this->setUser('t_mid',['level'=>99,'money'=>100000,'last_plant_f'=>$this->fish,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_ground_f WHERE id_user=3');
        for ($i=0;$i<4;$i++) $this->dbExec("INSERT INTO kolhoz_ground_f (id_user,id_plant,cultivator,soil,time) VALUES (3,0,'1','0',0)");
        $this->loginAs('t_mid');
    }
    private function action(): string
    {
        $page=$this->get('?f_myfarm',false)['body'];
        preg_match("~href=['\"](\\?f_myfarm&seat=[0-9]+&select=".$this->fish."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$matches);
        self::assertNotEmpty($matches);
        return $matches[1];
    }
    public function testSingleSeatFromPage(): void
    {
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant=?',[$this->fish]));
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame(2,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant=?',[$this->fish]));
    }
    public function testFishChoicePageProducesWorkingLink(): void
    {
        $id=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_ground_f WHERE id_user=3');
        $page=$this->get('?f_myfarm&seat='.$id,false)['body'];
        preg_match("~href=['\"](\\?f_myfarm&seat=".$id."&select=".$this->fish."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        self::assertSame(200,$this->get($match[1],false)['code']);
        self::assertSame($this->fish,(int)$this->dbValue('SELECT id_plant FROM kolhoz_ground_f WHERE id=?',[$id]));
    }
    public function testFailureAllowsRetry(): void
    {
        $path=$this->action(); $before=$this->user('t_mid')['money'];
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_pond_single_seat_failure BEFORE UPDATE ON kolhoz_ground_f FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame($before,$this->user('t_mid')['money']);
            self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant<>0'));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_pond_single_seat_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant=?',[$this->fish]));
    }
}
