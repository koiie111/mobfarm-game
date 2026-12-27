<?php
final class PlantChoiceOnceTest extends HttpTestCase
{
    private function prepare(string $kind): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>99,'last_plant'=>0,'last_plant2'=>0,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_mid');
    }
    private function action(string $kind): array
    {
        $route=$kind==='farm'?'myfarm':'mycellar'; $key=$kind==='farm'?'change_plant':'change_plant2';
        $page=$this->get('?'.$route.'&'.$key,false)['body'];
        preg_match("~href=['\"](\\?".$route.'&'.$key."&select=([0-9]+)&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        return [$match[1],(int)$match[2]];
    }
    public function testNormalSelection(): void
    {
        foreach (['farm','cellar'] as $kind) {
            $this->prepare($kind); [$path,$id]=$this->action($kind); $column=$kind==='farm'?'last_plant':'last_plant2';
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame($id,(int)$this->user('t_mid')[$column]);
        }
    }
    public function testFailureAllowsRetry(): void
    {
        foreach (['farm','cellar'] as $kind) {
            $this->prepare($kind); [$path,$id]=$this->action($kind); $column=$kind==='farm'?'last_plant':'last_plant2';
            self::assertTrue(self::db()->query("CREATE TRIGGER eco06_plant_choice_failure BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.`$column`<>OLD.`$column` THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END"));
            try {
                self::assertSame(500,$this->get($path,false)['code']);
                self::assertSame(0,(int)$this->user('t_mid')[$column]);
            } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_plant_choice_failure'); }
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame($id,(int)$this->user('t_mid')[$column]);
        }
    }
}
