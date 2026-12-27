<?php

final class CsrfFarmOrderTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->dbExec('UPDATE kolhoz_user SET last_plant=0,gardener=0,trofim=0,workman=0 WHERE id=3');
        $this->dbExec("UPDATE kolhoz_collective_gos SET id_plant=5,active='1',time=2000000000 WHERE id=1");
    }

    private function selectedPlant(): string
    {
        return (string)self::db()->query('SELECT last_plant FROM kolhoz_user WHERE id=3')->fetch_row()[0];
    }

    public function testOrderRequiresTokenAndExistingLinkWorks(): void
    {
        foreach (['?myfarm&gos', '?myfarm&gos&t=wrong'] as $path) {
            $this->assertSame(403, $this->get($path, false)['code']);
            $this->assertSame('0', $this->selectedPlant());
        }
        $page = $this->get('?gos', false);
        preg_match("~href=['\"](\\?myfarm&gos=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page['body'],$match);
        self::assertNotEmpty($match);
        $this->get($match[1], false);
        $this->assertSame('5', $this->selectedPlant());
    }
    public function testNonMemberCannotJoinOrder(): void
    {
        $page=$this->get('?gos',false)['body'];
        preg_match("~href=['\"](\\?myfarm&gos=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user=3');
        $this->get($match[1], false);
        $this->assertSame('0', $this->selectedPlant());
    }
    public function testFailureAllowsRetry(): void
    {
        $page=$this->get('?gos',false)['body'];
        preg_match("~href=['\"](\\?myfarm&gos=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_order_choice_failure BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.last_plant<>OLD.last_plant THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END"));
        try {
            self::assertSame(500,$this->get($match[1],false)['code']);
            self::assertSame('0',$this->selectedPlant());
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_order_choice_failure'); }
        self::assertSame(200,$this->get($match[1],false)['code']);
        self::assertSame('5',$this->selectedPlant());
    }

}
