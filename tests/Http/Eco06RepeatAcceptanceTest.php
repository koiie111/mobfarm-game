<?php
final class Eco06RepeatAcceptanceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>99,'elysium_open'=>1,'rubies'=>100000000,'euro'=>100000,'money'=>'1000000000000000000000','gardener'=>0,'trofim'=>0,'workman'=>0,'goscomp'=>0]);
        $this->loginAs('t_mid');
    }
    private function link(string $page,string $pattern): string
    {
        $body=$this->decodedLinks($this->get($page,false)['body']);
        preg_match($pattern,$body,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }
    private function repeat(string $path,callable $state): void
    {
        self::assertSame(200,$this->get($path,false)['code']);
        $after=$state();
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame($after,$state());
    }
    public function testEquipmentAndHiringRepeat(): void
    {
        $this->setUser('t_mid',['cultivator'=>0]);
        $path=$this->link('?shop=cultivator&level',"~href=['\"](\\?shop=cultivator&level&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~");
        $this->repeat($path,fn()=>[$this->user('t_mid')['rubies'],$this->user('t_mid')['cultivator']]);
        $path=$this->link('?shop=workman&sell=1&tim=1',"~href=['\"](\\?shop=workman&sell=1&tim=1&workmaner&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~");
        $this->repeat($path,fn()=>[$this->user('t_mid')['rubies'],$this->user('t_mid')['workman_time']]);
    }
    public function testSelectionsAndSingleShelfRepeat(): void
    {
        $path=$this->link('?myfarm&change_plant',"~href=['\"](\\?myfarm&change_plant&select=[0-9]+&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~");
        $this->repeat($path,fn()=>$this->user('t_mid')['last_plant']);
        $this->dbExec("UPDATE kolhoz_polka2 SET id_plant2=0,cultivator2='0',time=0 WHERE id=2 AND id_user=3");
        $path=$this->link('?mycellar',"~href=['\"](\\?mycellar&cultivator2=2&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~");
        $this->repeat($path,fn()=>$this->dbValue('SELECT cultivator2 FROM kolhoz_polka2 WHERE id=2'));
    }
    public function testFarmPurchaseAndIncomeRepeat(): void
    {
        $this->dbExec('UPDATE kolhoz_petground SET id_pet=0 WHERE id=2 AND id_user=3');
        $path=$this->link('?mypetfarm&buy=2&select=1',"~href=['\"](\\?mypetfarm&buy=2&select=1&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~");
        $this->repeat($path,fn()=>[$this->user('t_mid')['money'],$this->dbValue('SELECT id_pet FROM kolhoz_petground WHERE id=2')]);
        $this->dbExec('UPDATE kolhoz_treeground SET id_pet=1,time_money2=14400 WHERE id=1 AND id_user=3');
        $path=$this->link('?mytreefarm',"~href=['\"](\\?mytreefarm&money=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~");
        $this->repeat($path,fn()=>[$this->user('t_mid')['money'],$this->dbValue('SELECT time_money2 FROM kolhoz_treeground WHERE id=1')]);
    }
    public function testVineAndPlanetPurchaseRepeat(): void
    {
        $this->dbExec('DELETE FROM kolhoz_vin WHERE id_user=3');
        $this->dbExec('INSERT INTO kolhoz_vin (id_user) VALUES (3)');
        $path=$this->link('?vin','~href="(\\?vin&new_loza&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~');
        $this->repeat($path,fn()=>[$this->user('t_mid')['euro'],$this->dbValue('SELECT COUNT(*) FROM kolhoz_vin WHERE id_user=3')]);
        $this->dbExec('DELETE FROM kolhoz_loc_money WHERE id_user=3');
        $this->dbExec('INSERT INTO kolhoz_loc_money (id_user) VALUES (3)');
        $path=$this->link('?elysium&location_one','~href="(\\?elysium&location_one&new_spaceship&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~');
        $this->repeat($path,fn()=>[$this->user('t_mid')['money'],$this->dbValue('SELECT COUNT(*) FROM kolhoz_loc_money WHERE id_user=3')]);
    }
    public function testCompetitionAndOrderRepeat(): void
    {
        $path=$this->link('?comp&in&select=5',"~href=['\"](\\?comp&in&select=5&order=[0-9]+&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~");
        $this->repeat($path,fn()=>[$this->user('t_mid')['rubies'],$this->user('t_mid')['goscomp']]);
        $this->dbExec("UPDATE kolhoz_collective_gos SET id_plant=5,active='1',time=2000000000 WHERE id=1");
        $path=$this->link('?gos',"~href=['\"](\\?myfarm&gos=[0-9]+&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~");
        $this->repeat($path,fn()=>$this->user('t_mid')['last_plant']);
    }
}
