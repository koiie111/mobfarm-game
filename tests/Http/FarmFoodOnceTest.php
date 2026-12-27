<?php
require_once __DIR__.'/../Support/ManualFoodLinks.php';
final class FarmFoodOnceTest extends HttpTestCase
{
    use ManualFoodLinks;
    private function prepare(string $kind): int
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>99,'fooder'=>1,'fooder2'=>1,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $table=$kind==='pet'?'kolhoz_petground':'kolhoz_treeground';
        self::db()->query("UPDATE `$table` SET id_pet=1, level=1, time=0 WHERE id=1 AND id_user=3");
        self::db()->query('DELETE FROM kolhoz_warehouse WHERE id_user=3');
        $this->dbExec('INSERT INTO kolhoz_warehouse (id_user,id_plant,count) VALUES (3,1,30)');
        $id=(int)$this->dbValue('SELECT MAX(id) FROM kolhoz_warehouse WHERE id_user=3');
        $this->loginAs('t_mid');
        return $id;
    }
    public function testNormalSingleFood(): void
    {
        foreach (['pet','tree'] as $kind) {
            $stock=$this->prepare($kind); $route=$kind==='pet'?'mypetfarm':'mytreefarm';
            self::assertSame(200,$this->get($this->foodLink($route,1,$stock),false)['code']);
            self::assertSame(27,(int)$this->dbValue('SELECT count FROM kolhoz_warehouse WHERE id=?',[$stock]));
        }
    }
    public function testBulkFoodAndFailureAllowsRetry(): void
    {
        foreach (['pet','tree'] as $kind) {
            $stock=$this->prepare($kind); $route=$kind==='pet'?'mypetfarm':'mytreefarm';
            $table=$kind==='pet'?'kolhoz_petground':'kolhoz_treeground';
            $path=$this->foodLink($route);
            self::assertTrue(self::db()->query("CREATE TRIGGER eco06_food_failure BEFORE UPDATE ON `$table` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
            try {
                self::assertSame(500,$this->get($path,false)['code']);
                self::assertSame(30,(int)$this->dbValue('SELECT count FROM kolhoz_warehouse WHERE id=?',[$stock]));
            } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_food_failure'); }
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertLessThan(30,(int)$this->dbValue('SELECT count FROM kolhoz_warehouse WHERE id=?',[$stock]));
        }
    }
    public function testEmptyStockDoesNotConsumeConfirmation(): void
    {
        foreach (['pet','tree'] as $kind) {
            $stock=$this->prepare($kind); $route=$kind==='pet'?'mypetfarm':'mytreefarm';
            $path=$this->foodLink($route,1,$stock);
            $this->dbExec('UPDATE kolhoz_warehouse SET count=0 WHERE id=?',[$stock]);
            self::assertSame(200,$this->get($path,false)['code']);
            $this->dbExec('UPDATE kolhoz_warehouse SET count=3 WHERE id=?',[$stock]);
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame(0,(int)$this->dbValue('SELECT count FROM kolhoz_warehouse WHERE id=?',[$stock]));
        }
    }
}
