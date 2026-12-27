<?php
final class PondPlantChoiceOnceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>99,'last_plant_f'=>0,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_mid');
    }
    private function action(): array
    {
        $page=$this->get('?f_myfarm&change_plant',false)['body'];
        preg_match("~href=['\"](\\?f_myfarm&change_plant&select=([0-9]+)&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        return [$match[1],(int)$match[2]];
    }
    public function testChoiceFromPage(): void
    {
        [$path,$id]=$this->action();
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame($id,(int)$this->user('t_mid')['last_plant_f']);
    }
    public function testFailureAllowsRetry(): void
    {
        [$path,$id]=$this->action();
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_pond_choice_failure BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.last_plant_f <> OLD.last_plant_f THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(0,(int)$this->user('t_mid')['last_plant_f']);
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_pond_choice_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame($id,(int)$this->user('t_mid')['last_plant_f']);
    }
}
