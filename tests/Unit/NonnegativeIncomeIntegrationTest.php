<?php
final class NonnegativeIncomeIntegrationTest extends HttpTestCase
{
    protected function setUp(): void {self::resetDb();}
    public function testNegativePetIncomeRollsBackWhenBalanceWouldBeNegative(): void { $this->assertNegativeIncomeRollsBack('pet'); }
    public function testNegativeTreeIncomeRollsBackWhenBalanceWouldBeNegative(): void { $this->assertNegativeIncomeRollsBack('tree'); }
    private function assertNegativeIncomeRollsBack(string $kind): void
    {
        require_once __DIR__.'/../../inc/db.php';
        require_once __DIR__.'/../../inc/lib/wallet.php';
        require_once __DIR__.'/../../inc/lib/pet_income.php';
        require_once __DIR__.'/../../inc/lib/tree_income.php';
        $GLOBALS['db']=self::db();
        $this->dbExec('UPDATE kolhoz_user SET money=5 WHERE id=3');
        $this->dbExec("UPDATE kolhoz_$kind SET money=-50 WHERE id=1");
        $this->dbExec("UPDATE kolhoz_{$kind}ground SET id_pet=1,time_money2=14400 WHERE id=1 AND id_user=3");
        try {if ($kind==='pet') collect_pet_income(3,1,time(),1,null); else collect_tree_income(3,1,time(),1,null); self::fail('negative result accepted');}
        catch (mysqli_sql_exception $e) {self::assertSame(3819,$e->getCode());}
        catch (RuntimeException $e) {self::assertContains($e->getMessage(),['Не удалось точно изменить баланс','Запрос к базе данных привёл к потере данных','Не удалось выполнить запрос к базе данных']);}
        self::assertSame('5.000000',(string)$this->dbValue('SELECT money FROM kolhoz_user WHERE id=3'));
        self::assertSame('14400',(string)$this->dbValue("SELECT time_money2 FROM kolhoz_{$kind}ground WHERE id=1"));
    }
}
