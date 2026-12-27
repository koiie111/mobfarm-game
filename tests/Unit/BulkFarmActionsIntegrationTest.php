<?php
final class BulkFarmActionsIntegrationTest extends HttpTestCase
{
    protected function setUp(): void { self::resetDb(); }

    protected function tearDown(): void
    {
        unset($GLOBALS['db']);
        parent::tearDown();
    }

    private function statementCount(string $name): int
    {
        $row=self::db()->query("SHOW SESSION STATUS LIKE 'Com_".$name."'")->fetch_row();
        return (int)$row[1];
    }

    public function testHarvestReadsPlantsOnceAndClearsAllLockedGrounds(): void
    {
        require_once __DIR__.'/../../inc/db.php';
        require_once __DIR__.'/../../inc/lib/manual_harvest.php';
        $GLOBALS['db']=self::db();
        $this->dbExec('UPDATE kolhoz_user SET harvester=1 WHERE id=3');
        $this->dbExec('UPDATE kolhoz_plant SET count=10 WHERE id=5');
        $this->dbExec('DELETE FROM kolhoz_ground WHERE id_user=3');
        $this->dbExec('DELETE FROM kolhoz_warehouse WHERE id_user=3');
        $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,time,soil,cultivator) VALUES (3,5,1,'1','1'),(3,5,1,'1','1')");
        $beforeSelect=$this->statementCount('select');
        $beforeUpdate=$this->statementCount('update');
        self::assertSame([true,20], manual_farm_harvest(3,null,100,[],[],null,false));
        self::assertSame(4,$this->statementCount('select')-$beforeSelect);
        // Не более одного обновления склада, грядок и игрока.
        self::assertLessThanOrEqual(3,$this->statementCount('update')-$beforeUpdate);
        self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=3 AND id_plant != 0'));
        self::assertSame('20',(string)$this->dbValue("SELECT SUM(count) FROM kolhoz_warehouse WHERE id_user=3 AND id_plant=5 AND arena='0'"));
    }

    public function testIncomeUpdatesAllLockedPlacesInOneStatement(): void
    {
        require_once __DIR__.'/../../inc/db.php';
        require_once __DIR__.'/../../inc/lib/wallet.php';
        require_once __DIR__.'/../../inc/lib/pet_income.php';
        require_once __DIR__.'/../../inc/lib/tree_income.php';
        $GLOBALS['db']=self::db();
        foreach (['pet','tree'] as $kind) {
            $this->dbExec("UPDATE kolhoz_$kind SET money=10 WHERE id=1");
            $this->dbExec("UPDATE kolhoz_{$kind}ground SET id_pet=1,time_money2=28801 WHERE id_user=3 AND id IN (1,2)");
            $this->dbExec('UPDATE kolhoz_user SET money=0,vetriak_time=0 WHERE id=3');
            $before=$this->statementCount('update');
            $result=$kind==='pet' ? collect_pet_income(3,null,100,1,null) : collect_tree_income(3,null,100,1,null);
            self::assertTrue($result);
            self::assertSame(3,$this->statementCount('update')-$before);
            self::assertSame('40.000000',(string)$this->dbValue('SELECT money FROM kolhoz_user WHERE id=3'));
            self::assertSame('2',(string)$this->dbValue("SELECT COUNT(*) FROM kolhoz_{$kind}ground WHERE id_user=3 AND id IN (1,2) AND time_money2=1 AND time_money=100 AND last_rf=100"));
        }
    }
}
