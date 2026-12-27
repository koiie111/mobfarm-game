<?php

use PHPUnit\Framework\Attributes\DataProvider;

final class WarehouseWarningsTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['gardener' => 0, 'garden_time' => 0, 'double_res' => 0]);
        $this->loginAs('t_mid');
    }

    public static function warehouses(): array
    {
        return [['warehouse', 'kolhoz_warehouse'], ['f_warehouse', 'kolhoz_warehouse_f']];
    }

    #[DataProvider('warehouses')]
    public function testUnknownItemRemainsOnDisplayAndCannotBeSold(string $route, string $table): void
    {
        self::db()->query("DELETE FROM `$table` WHERE id_user = 3");
        self::db()->query("INSERT INTO `$table` (id_user,id_plant,`count`,fish,arena) VALUES (3,999999,5,0,'0')");
        $id = (int)$this->dbValue("SELECT id FROM `$table` WHERE id_user = 3");
        $before = (string)$this->user('t_mid')['money'];
        $response = $this->get('?' . $route, false);
        $this->assertSame(200, $response['code']);
        $this->assertStringContainsString('Неизвестный товар', $response['body']);
        $suffix='&t='.$this->csrfToken();
        if (in_array($route,['warehouse','f_warehouse'],true)) {
            preg_match("~href=['\"]\\?".$route."&sell_all&t=[a-f0-9]{64}&once=([a-f0-9]{64})['\"]~",$response['body'],$link);
            $this->assertNotEmpty($link); $suffix.='&once='.$link[1];
        }
        $this->get('?' . $route . '&sell=' . $id . $suffix, false);
        $this->assertSame(1, (int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE id = ?", [$id]));
        $this->assertSame($before, (string)$this->user('t_mid')['money']);
        $this->get('?' . $route . '&sell_all' . $suffix, false);
        $this->assertSame(1, (int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE id = ?", [$id]));
        $this->assertSame($before, (string)$this->user('t_mid')['money']);
    }
    #[DataProvider('warehouses')]
    public function testBulkSaleWithUnknownItemKeepsKnownItemsToo(string $route, string $table): void
    {
        self::db()->query("DELETE FROM `$table` WHERE id_user = 3");
        $known = $route === 'warehouse' ? 5 : 1;
        $this->dbExec("INSERT INTO `$table` (id_user,id_plant,`count`,fish,arena) VALUES (3,?,5,0,'0'),(3,999999,5,0,'0')", [$known]);
        $before = (string)$this->user('t_mid')['money'];
        $page=$this->get('?'.$route)['body']; $suffix='&t='.$this->csrfToken();
        if (in_array($route,['warehouse','f_warehouse'],true)) {
            preg_match("~href=['\"]\\?".$route."&sell_all&t=[a-f0-9]{64}&once=([a-f0-9]{64})['\"]~",$page,$link);
            $this->assertNotEmpty($link); $suffix.='&once='.$link[1];
        }
        $this->get('?' . $route . '&sell_all' . $suffix);
        $this->assertSame(2, (int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE id_user = 3"));
        $this->assertSame($before, (string)$this->user('t_mid')['money']);
    }

    public static function markets(): array
    {
        return [['market', 'kolhoz_market', 'rubies'], ['kletka', 'kolhoz_storage3', 'money']];
    }

    #[DataProvider('markets')]
    public function testUnknownMarketItemIsNotSold(string $route, string $table, string $currency): void
    {
        self::db()->query("DELETE FROM `$table` WHERE id_user = 3");
        self::db()->query("INSERT INTO `$table` (id_user,id_plant2,`count`,arena) VALUES (3,999999,5,'0')");
        $id = (int)$this->dbValue("SELECT id FROM `$table` WHERE id_user = 3");
        $before = (string)$this->user('t_mid')[$currency];
        $response = $this->get('?' . $route, false);
        $this->assertSame(200, $response['code']);
        $this->assertStringContainsString('Неизвестный товар', $response['body']);
        $suffix='&t='.$this->csrfToken();
        if (in_array($route,['market','kletka'],true)) {
            preg_match("~href=['\"]\\?".$route."&sell_all&t=[a-f0-9]{64}&once=([a-f0-9]{64})['\"]~",$response['body'],$link);
            $this->assertNotEmpty($link); $suffix.='&once='.$link[1];
        }
        foreach (['sell=' . $id, 'sell_all'] as $action) {
            $this->get('?' . $route . '&' . $action . $suffix, false);
            $this->assertSame(1, (int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE id = ?", [$id]));
            $this->assertSame($before, (string)$this->user('t_mid')[$currency]);
        }
    }

    public function testMissingTaxColumnDoesNotChangeMarketPrice(): void
    {
        self::db()->query("DELETE FROM kolhoz_market WHERE id_user = 3");
        self::db()->query("INSERT INTO kolhoz_market (id_user,id_plant2,`count`,arena) VALUES (3,277,10,'0')");
        $id = (int)self::db()->insert_id;
        $price = (int)$this->dbValue('SELECT FLOOR(rubies / `count` * 10) FROM kolhoz_plant2 WHERE id = 277');
        $before = (int)$this->user('t_mid')['rubies'];
        $page=$this->get('?market', false)['body'];
        preg_match("~href=['\"](\\?market&sell_all&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~", $page, $link);
        self::assertNotEmpty($link);
        self::assertSame(200, $this->get(str_replace('&sell_all', '&sell='.$id, $link[1]))['code']);
        $this->assertSame($before + $price, (int)$this->user('t_mid')['rubies']);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_market WHERE id = ?', [$id]));
    }

}
