<?php
// SEC-05.14: GET-действия склада, рынка, обмена, квестов и рубинопада требуют токен сессии.

final class CsrfGetStorageTest extends HttpTestCase
{
    private int $me;

    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level' => 99, 'rubies' => 100000, 'money' => 100000000, 'double_res' => 0]);
        $this->loginAs('t_mid');
        $this->me = (int)$this->user('t_mid')['id'];
        // В схеме нет полей квестов и «umoney2» — добавляем для проверки обработчиков
        foreach (['umoney2' => 'BIGINT DEFAULT 0', 'last_zadanie' => 'INT NULL', 'zad_set' => 'INT DEFAULT 0'] as $col => $type) {
            if (!self::db()->query("SHOW COLUMNS FROM kolhoz_user LIKE '$col'")->num_rows) {
                self::db()->query("ALTER TABLE kolhoz_user ADD COLUMN `$col` $type");
            }
        }
        // Этих таблиц нет в дампе (шахта и квесты в игре отключены схемой), создаём минимальные копии для проверки обработчиков
        self::db()->query('CREATE TABLE IF NOT EXISTS kolhoz_storage LIKE kolhoz_storage3');
        self::db()->query('CREATE TABLE IF NOT EXISTS kolhoz_quarry LIKE kolhoz_quarry3');
        self::db()->query("INSERT INTO kolhoz_quarry (id, name, money, `count`) VALUES (1, 'Камень', 100, 1)");
        self::db()->query('CREATE TABLE IF NOT EXISTS zadaniy (id INT AUTO_INCREMENT PRIMARY KEY, id_plant INT, `count` INT, priz INT, `level` INT)');
        $top = self::db()->query('SELECT id, `level` FROM kolhoz_plant ORDER BY `level` DESC LIMIT 1')->fetch_assoc();
        self::db()->query("INSERT INTO zadaniy (id_plant, `count`, priz, `level`) VALUES ({$top['id']}, 10, 7, {$top['level']})");
    }

    private function token(): string
    {
        return '&t=' . $this->csrfToken();
    }

    private function wallet(): array
    {
        $u = $this->user('t_mid');
        return [$u['money'], $u['rubies'], $u['time_obmen'], $u['zad_set'], $u['last_zadanie']];
    }

    private function rows(string $table): array
    {
        return self::db()->query("SELECT * FROM `$table` ORDER BY ".($table==='kolhoz_podarok'?'user_id':'id'))->fetch_all(MYSQLI_ASSOC);
    }

    /** Без токена и с неверным токеном — 403, баланс и таблица не меняются. */
    private function reject(string $path, ?string $table = null): void
    {
        $wallet = $this->wallet();
        $rows = $table ? $this->rows($table) : null;
        foreach (['', '&t=invalid'] as $token) {
            $this->assertSame(403, $this->get($path . $token, false)['code'], $path);
            $this->assertSame($wallet, $this->wallet(), $path);
            if ($table) {
                $this->assertSame($rows, $this->rows($table), $path);
            }
        }
    }

    private function warehouseLink(?int $id=null): string
    {
        $page=$this->get('?warehouse',false)['body'];
        $key=$id===null ? 'sell_all' : 'sell='.$id;
        preg_match("~href=['\"](\\?warehouse&".$key."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        $this->assertNotEmpty($m); return $m[1];
    }

    private function warehouseItem(): int
    {
        self::db()->query("INSERT INTO `kolhoz_warehouse` SET `id_user` = {$this->me}, `id_plant` = 5, `count` = 10");
        return (int)self::db()->insert_id;
    }

    public function testWarehouseSell(): void
    {
        $id = $this->warehouseItem();
        $this->reject("?warehouse&sell=$id", 'kolhoz_warehouse');
        $this->reject('?warehouse&sell_all', 'kolhoz_warehouse');
        $this->assertMatchesRegularExpression("/warehouse&sell=$id&t=[0-9a-f]{64}/", $this->get('?warehouse')['body']);
        $this->assertMatchesRegularExpression('/warehouse&sell_all&t=[0-9a-f]{64}/', $this->get('?warehouse')['body']);

        $money = (int)$this->user('t_mid')['money'];
        $this->get($this->warehouseLink($id), false);
        $this->assertGreaterThan($money, (int)$this->user('t_mid')['money']);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id = ?', [$id]));
    }

    public function testWarehouseSellAll(): void
    {
        $this->warehouseItem();
        $money = (int)$this->user('t_mid')['money'];
        $this->get($this->warehouseLink(), false);
        $this->assertGreaterThan($money, (int)$this->user('t_mid')['money']);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user = ?', [$this->me]));
    }

    public function testFishWarehouseSell(): void
    {
        self::db()->query("INSERT INTO `kolhoz_warehouse_f` SET `id_user` = {$this->me}, `id_plant` = 1, `count` = 10, `fish` = 1");
        $id = (int)self::db()->insert_id;
        $this->reject("?f_warehouse&sell=$id&fish", 'kolhoz_warehouse_f');
        $this->reject('?f_warehouse&sell_all&fish', 'kolhoz_warehouse_f');
        $this->assertMatchesRegularExpression('/f_warehouse&sell_all&t=[0-9a-f]{64}/', $this->get('?f_warehouse')['body']);

        $page=$this->get('?f_warehouse',false)['body'];
        preg_match("~href=['\"]\\?f_warehouse&sell_all&t=[a-f0-9]{64}&once=([a-f0-9]{64})['\"]~",$page,$link);
        $this->assertNotEmpty($link);
        $this->get("?f_warehouse&sell=$id&fish" . $this->token().'&once='.$link[1], false);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse_f WHERE id = ?', [$id]));
    }

    public function testMarketSell(): void
    {
        self::db()->query("INSERT INTO `kolhoz_market` SET `id_user` = {$this->me}, `id_plant2` = 277, `count` = 10");
        $id = (int)self::db()->insert_id;
        $this->reject("?market&sell=$id", 'kolhoz_market');
        $this->reject('?market&sell_all', 'kolhoz_market');
        $this->assertMatchesRegularExpression('/market&sell_all&t=[0-9a-f]{64}/', $this->get('?market')['body']);

        $rubies = (int)$this->user('t_mid')['rubies'];
        $page=$this->get('?market',false)['body'];
        preg_match("~href=['\"](\\?market&sell_all&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$link);
        $this->assertNotEmpty($link); $this->get($link[1], false);
        $this->assertGreaterThan($rubies, (int)$this->user('t_mid')['rubies']);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_market WHERE id_user = ?', [$this->me]));
    }

    public function testStorageSell(): void
    {
        self::db()->query("INSERT INTO `kolhoz_storage` SET `id_user` = {$this->me}, `id_plant2` = 1, `count` = 10");
        $id = (int)self::db()->insert_id;
        $this->reject("?storage&sell=$id", 'kolhoz_storage');
        $this->reject('?storage&sell_all', 'kolhoz_storage');
        $this->assertMatchesRegularExpression('/storage&sell_all&t=[0-9a-f]{64}/', $this->get('?storage')['body']);

        $money = (int)$this->user('t_mid')['money'];
        // продажа одной позиции (sell=) падает на db_fetch_array(..., 0) — см. «Найдено попутно», проверяем «продать оптом»
        $page=$this->get('?storage',false)['body'];
        preg_match("~href=['\"](\\?storage&sell_all&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$link);
        $this->assertNotEmpty($link); $this->get($link[1], false);
        $this->assertGreaterThan($money, (int)$this->user('t_mid')['money']);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_storage WHERE id = ?', [$id]));
    }

    public function testCageSell(): void
    {
        self::db()->query("INSERT INTO `kolhoz_storage3` SET `id_user` = {$this->me}, `id_plant2` = 1, `count` = 10");
        $id = (int)self::db()->insert_id;
        $this->reject("?kletka&sell=$id", 'kolhoz_storage3');
        $this->reject('?kletka&sell_all', 'kolhoz_storage3');
    }

    public function testWarehouseTaxCreditsPlayerAndCollectiveOnce(): void
    {
        $collective = (int)$this->dbValue('SELECT id FROM kolhoz_collective ORDER BY id LIMIT 1');
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user = ?', [$this->me]);
        $this->dbExec('INSERT INTO kolhoz_collective_user (id_user, id_collective, status) VALUES (?, ?, 7)', [$this->me, $collective]);
        $this->dbExec('UPDATE kolhoz_collective SET nalog = 10 WHERE id = ?', [$collective]);
        $id = $this->warehouseItem();
        $price = (int)$this->dbValue('SELECT FLOOR(p.money / p.count * w.count) FROM kolhoz_warehouse w JOIN kolhoz_plant p ON p.id = w.id_plant WHERE w.id = ?', [$id]);
        $tax = (int)floor($price / 10);
        $before = (int)$this->user('t_mid')['money'];
        $cash = (int)$this->dbValue('SELECT money FROM kolhoz_collective WHERE id = ?', [$collective]);

        $path=$this->warehouseLink($id);
        $this->get($path, false);
        $this->assertSame($before + $price - $tax, (int)$this->user('t_mid')['money']);
        $this->assertSame($cash + $tax, (int)$this->dbValue('SELECT money FROM kolhoz_collective WHERE id = ?', [$collective]));
        $this->assertSame(409,$this->get($path, false)['code']);
        $this->assertSame($before + $price - $tax, (int)$this->user('t_mid')['money']);
        $this->assertSame($cash + $tax, (int)$this->dbValue('SELECT money FROM kolhoz_collective WHERE id = ?', [$collective]));
    }

    public function testCageBulkSaleRemovesSoldRows(): void
    {
        $this->dbExec("INSERT INTO kolhoz_quarry3 (id, name, money, `count`) VALUES (1, 'Камень', 100, 1)");
        $this->dbExec('INSERT INTO kolhoz_storage3 (id_user, id_plant2, count) VALUES (?, 1, 10)', [$this->me]);
        $id = (int)self::db()->insert_id;
        $before = (int)$this->user('t_mid')['money'];
        $page=$this->get('?kletka',false)['body'];
        preg_match("~href=['\"](\\?kletka&sell_all&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$link);
        $this->assertNotEmpty($link); $path=$link[1]; $this->get($path, false);
        $after = (int)$this->user('t_mid')['money'];
        $this->assertGreaterThan($before, $after);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_storage3 WHERE id = ?', [$id]));
        $this->assertSame(409,$this->get($path, false)['code']);
        $this->assertSame($after, (int)$this->user('t_mid')['money']);
    }

    public function testMarketSingleSaleCreditsRubiesAfterTax(): void
    {
        if (!self::db()->query("SHOW COLUMNS FROM kolhoz_collective LIKE 'nalog2'")->num_rows) {
            self::db()->query('ALTER TABLE kolhoz_collective ADD COLUMN nalog2 INT NOT NULL DEFAULT 0');
        }
        $collective = (int)$this->dbValue('SELECT id FROM kolhoz_collective ORDER BY id LIMIT 1');
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user = ?', [$this->me]);
        $this->dbExec('INSERT INTO kolhoz_collective_user (id_user, id_collective, status) VALUES (?, ?, 7)', [$this->me, $collective]);
        $this->dbExec('UPDATE kolhoz_collective SET nalog2 = 10 WHERE id = ?', [$collective]);
        $this->dbExec('INSERT INTO kolhoz_market (id_user, id_plant2, count) VALUES (?, 277, 10)', [$this->me]);
        $id = (int)self::db()->insert_id;
        $price = (int)$this->dbValue('SELECT FLOOR(p.rubies / p.count * m.count) FROM kolhoz_market m JOIN kolhoz_plant2 p ON p.id = m.id_plant2 WHERE m.id = ?', [$id]);
        $tax = (int)floor($price / 10);
        $before = (int)$this->user('t_mid')['rubies'];
        $cash = (int)$this->dbValue('SELECT rubies FROM kolhoz_collective WHERE id = ?', [$collective]);

        $page=$this->get('?market',false)['body'];
        preg_match("~href=['\"]\\?market&sell_all&t=[a-f0-9]{64}&once=([a-f0-9]{64})['\"]~",$page,$link);
        $this->assertNotEmpty($link);
        $this->get("?market&sell=$id" . $this->token().'&once='.$link[1], false);
        $this->assertSame($before + $price - $tax, (int)$this->user('t_mid')['rubies']);
        $this->assertSame($cash + $tax, (int)$this->dbValue('SELECT rubies FROM kolhoz_collective WHERE id = ?', [$collective]));
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_market WHERE id = ?', [$id]));
    }

    public function testForeignItemsCannotBeSoldById(): void
    {
        $other = (int)$this->user('t_rich')['id'];
        $cases = [
            ['kolhoz_warehouse', 'id_plant', 5, '?warehouse'],
            ['kolhoz_warehouse_f', 'id_plant', 1, '?f_warehouse'],
            ['kolhoz_market', 'id_plant2', 277, '?market'],
            ['kolhoz_storage', 'id_plant2', 1, '?storage'],
            ['kolhoz_storage3', 'id_plant2', 1, '?kletka'],
        ];
        foreach ($cases as [$table, $plantColumn, $plantId, $route]) {
            $this->dbExec("INSERT INTO `$table` (`id_user`, `$plantColumn`, `count`) VALUES (?, ?, 10)", [$other, $plantId]);
            $id = (int)self::db()->insert_id;
            $this->dbExec("INSERT INTO `$table` (`id_user`, `$plantColumn`, `count`) VALUES (?, ?, 10)", [$this->me, $plantId]);
            $page=$this->get($route,false)['body'];
            preg_match("~href=['\"]".preg_quote($route,'~')."&sell_all&t=[a-f0-9]{64}&once=([a-f0-9]{64})['\"]~",$page,$link);
            $this->assertNotEmpty($link, $route);
            $before=$this->wallet();
            $this->get($route . '&sell=' . $id . $this->token().'&once='.$link[1], false);
            $this->assertSame(1, (int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE `id` = ? AND `id_user` = ?", [$id, $other]), $route);
            $this->assertSame($before,$this->wallet(),$route);
            $this->assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$link[1])]),$route);
        }
    }

    public function testBuyPlantShops(): void
    {
        $this->reject('?buy_plant&select=5', 'kolhoz_warehouse');
        $this->reject('?buy_plant2&select=277', 'kolhoz_market');
        $plantPage=$this->get('?buy_plant')['body'];
        $this->assertMatchesRegularExpression('/buy_plant&select=\d+&page=\d+&t=[0-9a-f]{64}&once=[0-9a-f]{64}/', $plantPage);
        preg_match('/(\?buy_plant&select=5&page=\d+&t=[0-9a-f]{64}&once=[0-9a-f]{64})/', $plantPage, $plantLink);
        $this->assertNotEmpty($plantLink);
        $recipePage=$this->get('?buy_plant2')['body'];
        $this->assertMatchesRegularExpression('/buy_plant2&select=\d+&page=\d+&t=[0-9a-f]{64}&once=[0-9a-f]{64}/', $recipePage);
        preg_match('/[&?]once=([0-9a-f]{64})/', $recipePage, $recipeToken);
        $this->assertNotEmpty($recipeToken);

        $this->get($plantLink[1], false);
        $this->assertSame(100, (int)$this->dbValue('SELECT `count` FROM kolhoz_warehouse WHERE id_user = ? AND id_plant = 5', [$this->me]));
        $this->get('?buy_plant2&select=277' . $this->token() . '&once=' . $recipeToken[1], false);
        $this->assertSame(100, (int)$this->dbValue('SELECT `count` FROM kolhoz_market WHERE id_user = ? AND id_plant2 = 277', [$this->me]));
    }

    public function testConverter(): void
    {
        foreach (['all', 'one', 'money_one', 'money_ten', 'money_all'] as $act) {
            $this->reject("?converter&$act");
        }
        $body = $this->get('?converter')['body'];
        foreach (['money_one', 'money_ten', 'money_all'] as $act) {
            $this->assertMatchesRegularExpression("/converter&$act&t=[0-9a-f]{64}&once=[0-9a-f]{64}/", $body);
        }

        $u = $this->user('t_mid');
        preg_match('/[&?]once=([a-f0-9]{64})/', $body, $converterToken);
        $this->assertNotEmpty($converterToken);
        $this->get('?converter&money_one' . $this->token() . '&once=' . $converterToken[1], false);
        $this->assertSame((string)((int)$u['rubies'] - 1), $this->user('t_mid')['rubies']);
        $this->assertSame((string)((int)$u['money'] + 2000), $this->user('t_mid')['money']);
    }

    public function testQuest(): void
    {
        $quest = self::db()->query('SELECT * FROM zadaniy ORDER BY id LIMIT 1')->fetch_assoc();
        $this->setUser('t_mid', ['level' => (int)$quest['level']]);
        $this->reject("?quest&add={$quest['id']}");
        $this->reject('?quest&sort=1');
        $body = $this->get('?quest')['body'];
        $this->assertMatchesRegularExpression('/quest&sort=1&t=[0-9a-f]{64}/', $body);
        $this->assertMatchesRegularExpression('/quest&add=\d+&t=[0-9a-f]{64}/', $body);

        $this->get("?quest&add={$quest['id']}" . $this->token(), false);
        $this->assertSame((int)$quest['id_plant'], (int)$this->user('t_mid')['last_zadanie']);

        $this->reject('?quest&gotovo', 'kolhoz_warehouse');
        $this->reject('?quest&gotovo_all', 'kolhoz_warehouse');
        $this->assertStringContainsString('Текущее задание', $this->get('?quest')['body']);
    }

    public function testRubpadTake(): void
    {
        // Состояние использует штатный PK user_id восстановленной схемы.
        self::db()->query("INSERT INTO kolhoz_podarok (user_id, last_auth, stage) VALUES ({$this->me}, 0, 1)");
        $this->reject('?rubpad&take', 'kolhoz_podarok');
        $rubies = (int)$this->user('t_mid')['rubies'];
        $once = $this->renderedActionToken('?rubpad');
        $this->post('?rubpad&take', ['once' => $once], false);
        self::assertSame(409, $this->post('?rubpad&take', ['once' => $once], false)['code']);
        $this->assertSame($rubies + 10, (int)$this->user('t_mid')['rubies']);
        $this->dbExec('UPDATE kolhoz_podarok SET last_auth=0 WHERE user_id=?', [$this->me]);
        self::assertSame(409, $this->post('?rubpad&take', ['once' => $once], false)['code']);
        $this->post('?rubpad&take', ['once' => $this->renderedActionToken('?rubpad')]);
        self::assertSame($rubies + 30, (int)$this->user('t_mid')['rubies']);
    }
}
