<?php
// SEC-05.13: GET-действия охоты, арены, лотереи, рулеток, виноградника, Elysium и питомцев требуют токен сессии.

final class CsrfGetGamesTest extends HttpTestCase
{
    private int $me;

    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', [
            'level' => 99, 'rubies' => 100000, 'money' => 100000000, 'euro' => 10000,
            'arena2' => 0, 'arena2max' => 100, 'zkl' => 10, 'elysium_open' => 1, 'puly' => 5, 'pulym' => 5,
        ]);
        $this->loginAs('t_mid');
        $this->me = (int)$this->user('t_mid')['id'];
    }

    private function token(): string
    {
        return '&t=' . $this->csrfToken();
    }

    /** Состояние игрока: все числовые поля, которые трогают действия. */
    private function wallet(): array
    {
        $u = $this->user('t_mid');
        return [$u['money'], $u['rubies'], $u['euro'], $u['zkl'], $u['puly'], $u['pulym'], $u['rating']];
    }

    /** Без токена и с неверным токеном — 403, баланс не меняется. */
    private function reject(string $path, ?string $table = null): void
    {
        $wallet = $this->wallet();
        $rows = $table ? self::db()->query("SELECT * FROM `$table`")->fetch_all(MYSQLI_ASSOC) : null;
        foreach (['', '&t=invalid'] as $token) {
            $this->assertSame(403, $this->get($path . $token, false)['code'], $path);
            $this->assertSame($wallet, $this->wallet(), $path);
            if ($table) {
                $this->assertSame($rows, self::db()->query("SELECT * FROM `$table`")->fetch_all(MYSQLI_ASSOC), $path);
            }
        }
    }

    private function hunter(): void
    {
        self::db()->query("INSERT INTO oxota (ids, time_s, date_r, patron) VALUES ({$this->me}, 1, 1, 10)");
    }

    public function testHuntingRejectsWithoutToken(): void
    {
        $this->hunter();
        foreach (['?ohota_lock&action=lok1', '?ohota_pokypka&action=1', '?ohota_pokypka&action=11',
            '?ohota_prod_zver&action=1', '?ohota_ok'] as $path) {
            $this->reject($path, 'oxota');
        }
    }

    public function testHuntingLocationAndShopWithToken(): void
    {
        $this->hunter();
        $this->assertMatchesRegularExpression('/ohota_lock&action=lok2&t=[0-9a-f]{64}/', $this->get('?ohota_lock')['body']);
        $this->get('?ohota_lock&action=lok2' . $this->token(), false);
        $this->assertSame('3', $this->dbValue('SELECT lok FROM oxota WHERE ids = ?', [$this->me]));

        $body = $this->decodedLinks($this->get('?ohota_pokypka')['body']);
        self::assertSame(1, preg_match('~href="(\?ohota_pokypka&action=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~', $body, $match));
        $this->get($match[1]);
        self::assertSame(409, $this->get($match[1], false)['code']);
        $this->assertSame('99950', $this->user('t_mid')['rubies']);
        $this->assertSame(20, (int)$this->dbValue('SELECT patron FROM oxota WHERE ids = ?', [$this->me]));
    }

    public function testHuntingShotWithToken(): void
    {
        $this->hunter();
        $body = $this->decodedLinks($this->get('?ohota_index')['body']);
        self::assertSame(1, preg_match('~href="(\?ohota_ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~', $body, $match));
        $this->get($match[1]);
        $this->dbExec('UPDATE oxota SET time=0 WHERE ids=?', [$this->me]);
        self::assertSame(409, $this->get($match[1], false)['code']);
        $this->assertSame(9, (int)$this->dbValue('SELECT patron FROM oxota WHERE ids = ?', [$this->me]));
    }

    /**
     * Блок улучшений арены (hp1, hp_all, LinkGetOkArena1–5) в текущей схеме недостижим: ему нужны поля
     * kolhoz_user.tachka/time_tachka/hp_time, которых нет в дампе. Токен в них добавлен, но проверяется
     * только действия «Напасть» и магазин овощей; add_boy и отмена боя (go_boy) требуют активного боя.
     */
    public function testArenaRejectsWithoutToken(): void
    {
        foreach (['?battle&id=1', '?bbp&select=5'] as $path) {
            $this->reject($path, 'arena');
        }
    }

    public function testArenaShopWithToken(): void
    {
        $page=$this->get('?bbp', false)['body'];
        $this->assertMatchesRegularExpression('/\?bbp&select=\d+&page=\d+&t=[0-9a-f]{64}&once=[0-9a-f]{64}/', $page);
        preg_match('/[&?]once=([a-f0-9]{64})/', $page, $token);
        $this->assertNotEmpty($token);
        $this->get('?bbp&select=5' . $this->token() . '&once=' . $token[1], false);
        $this->assertLessThan(100000, (int)$this->user('t_mid')['rubies']);
        $this->assertSame(300, (int)$this->dbValue('SELECT `count` FROM kolhoz_warehouse WHERE id_user = ? AND id_plant = 5', [$this->me]));
    }

    public function testLotteryRejectsWithoutToken(): void
    {
        $this->reject('?lottery&start=1');
        $this->assertMatchesRegularExpression('/\?lottery&start=1&t=[0-9a-f]{64}&once=[0-9a-f]{64}/', $this->get('?lottery', false)['body']);
    }

    public function testRoulettesRejectWithoutToken(): void
    {
        foreach (['?ruletka&go', '?ruletka&puly', '?ruletkam&go', '?ruletkam&pulym'] as $path) {
            $this->reject($path);
        }
    }

    public function testRouletteBuyWithToken(): void
    {
        $page=$this->get('?ruletka',false)['body'];
        preg_match("~href=['\"](\?ruletka&puly&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$link);
        $this->assertNotEmpty($link);
        $this->get($link[1], false);
        $this->assertSame('99975', $this->user('t_mid')['rubies']);
        $this->assertSame('105', $this->user('t_mid')['puly']);
        $page=$this->get('?ruletkam',false)['body'];
        preg_match("~href=['\"](\?ruletkam&pulym&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$link);
        $this->assertNotEmpty($link);
        $this->get($link[1], false);
        $this->assertSame('99974', $this->user('t_mid')['rubies']);
        $this->assertSame('6', $this->user('t_mid')['pulym']);
    }

    /** Нехватающие в фикстуре поля игрока добавляются только в тестовую БД (сбрасывается resetDb). */
    private function userColumns(array $cols): void
    {
        foreach ($cols as $col) {
            if (!$this->dbValue("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'kolhoz_user' AND column_name = ?", [$col])) {
                self::db()->query("ALTER TABLE kolhoz_user ADD COLUMN `$col` INT NOT NULL DEFAULT 0");
            }
        }
    }

    /** В фикстуре нет таблицы и полей пасеки: создаём минимальные синтетические (сбрасываются resetDb). */
    private function paseka(): void
    {
        self::db()->query('CREATE TABLE IF NOT EXISTS kolhoz_paseka_belts (id INT AUTO_INCREMENT PRIMARY KEY, id_user INT, product INT DEFAULT 0, acceleration INT DEFAULT 0, start_time INT DEFAULT 0, end_time INT DEFAULT 0, results INT DEFAULT 0)');
        $this->userColumns(['paseka_time', 'med']);
    }

    public function testPasekaRejectsWithoutToken(): void
    {
        $this->paseka();
        $this->setUser('t_mid', ['paseka_time' => time() + 86400]);
        self::db()->query("INSERT INTO kolhoz_paseka_belts (id_user) VALUES ({$this->me})");
        foreach (['?paseka&payment_alm', '?paseka&product=1', '?paseka&acceleration=1',
            '?paseka&extraction=1', '?paseka&new_belt'] as $path) {
            $this->reject($path, 'kolhoz_paseka_belts');
        }
    }

    public function testPasekaPaymentWithToken(): void
    {
        $this->paseka();
        preg_match('/href="(\?paseka&payment_alm&once=[0-9a-f]{64}&t=[0-9a-f]{64})"/', $this->get('?paseka', false)['body'], $match);
        $this->assertNotEmpty($match);
        $this->get($match[1], false);
        $this->assertSame(7, (int)$this->user('t_mid')['zkl']);
        $this->assertGreaterThan(time(), (int)$this->user('t_mid')['paseka_time']);
    }

    public function testVineyardRejectsWithoutToken(): void
    {
        foreach (['?vin&product=1', '?vin&acceleration=1', '?vin&extraction=1', '?vin&new_loza'] as $path) {
            $this->reject($path, 'kolhoz_vin');
        }
    }

    public function testVineyardNewVineWithToken(): void
    {
        $body = $this->get('?vin', false)['body'];
        $before = (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_vin WHERE id_user = ?', [$this->me]);
        preg_match('~href="(\?vin&new_loza&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$body,$link);
        self::assertNotEmpty($link);
        $this->get($link[1], false);
        $this->assertSame($before + 1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_vin WHERE id_user = ?', [$this->me]));
        $this->assertSame(10000 - ($before + 1) * 1000, (int)$this->user('t_mid')['euro']);
    }

    public function testVineyardAndPlanetActionLinksCarryUsableTokens(): void
    {
        $this->setUser('t_mid', ['rubies' => 100000000]);
        foreach (['kolhoz_vin' => '?vin', 'kolhoz_loc_money' => '?elysium&location_one',
            'kolhoz_loc_rubies' => '?elysium&location_two'] as $table => $page) {
            $this->dbExec("DELETE FROM `$table` WHERE id_user = ?", [$this->me]);
            $now = time();
            foreach ([[0, 0, 0], [1, $now - 600, $now + 3600], [1, $now - 600, $now - 1]] as [$product, $start, $end]) {
                $this->dbExec("INSERT INTO `$table` (id_user, product, acceleration, start_time, end_time, results) VALUES (?, ?, 0, ?, ?, 0)", [$this->me, $product, $start, $end]);
            }
            $body = $this->get($page, false)['body'];
            $nonce='&once=[a-f0-9]{64}';
            foreach (['product', 'acceleration', 'extraction'] as $action) {
                $pattern = '~href="(' . preg_quote($page, '~') . '&' . $action . '=\d+&t=[a-f0-9]{64}'.$nonce.')"~';
                self::assertMatchesRegularExpression($pattern, $body, $table . ' ' . $action);
            }
            preg_match('~href="(' . preg_quote($page, '~') . '&product=(\d+)&t=[a-f0-9]{64}'.$nonce.')"~', $body, $link);
            self::assertNotEmpty($link);
            self::assertNotSame(403, $this->get($link[1], false)['code']);
            self::assertSame(1, (int)$this->dbValue("SELECT product FROM `$table` WHERE id = ?", [(int)$link[2]]));
        }
    }

    public function testElysiumRejectsWithoutToken(): void
    {
        foreach (['one' => 'kolhoz_loc_money', 'two' => 'kolhoz_loc_rubies'] as $loc => $table) {
            foreach (['product=1', 'acceleration=1', 'extraction=1', 'new_spaceship'] as $action) {
                $this->reject("?elysium&location_$loc&$action", $table);
            }
        }
    }

    public function testElysiumActivationRejectsWithoutToken(): void
    {
        $this->setUser('t_mid', ['elysium_open' => 0, 'euro' => 5000]);
        $this->reject('?elysium&activation');
        $this->assertSame(0, (int)$this->user('t_mid')['elysium_open']);
        $this->get('?elysium&activation' . $this->token(), false);
        $this->assertSame(1, (int)$this->user('t_mid')['elysium_open']);
        $this->assertSame(0, (int)$this->user('t_mid')['euro']);
    }

    public function testElysiumNewSpaceshipWithToken(): void
    {
        $body = $this->get('?elysium&location_one', false)['body'];
        preg_match('~href="(\?elysium&location_one&new_spaceship&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$body,$link);
        self::assertNotEmpty($link);
        $this->get($link[1], false);
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_loc_money WHERE id_user = ?', [$this->me]));
    }

    public function testPetActionsRejectWithoutToken(): void
    {
        self::db()->query("INSERT INTO Grey_Pet (id_user, id_pet, name, corm, water, time_corm, time_water, rating, level, brak) VALUES ({$this->me}, 1, 'Бобик', 1, 1, 0, 0, 0, 0, 99)");
        self::db()->query("INSERT INTO Grey_Pet_Zags (storona, time_golos, id_user, golos) VALUES (0, 0, {$this->me}, 0)");
        $this->assertStringNotContainsString('сделал вам приглашение', $this->get('?Pet', false)['body']);
        foreach (['?Pet&corm', '?Pet&water', '?Pet&Razvod', '?Pet&NoZags', '?Pet&YesZags'] as $path) {
            $this->reject($path, 'Grey_Pet');
        }
        foreach (['?Pet&NoZags', '?Pet&YesZags'] as $path) {
            $this->assertSame(409, $this->get($path.$this->token(), false)['code']);
        }
        $this->assertSame(99, (int)$this->dbValue('SELECT brak FROM Grey_Pet WHERE id_user = ?', [$this->me]));
    }

    public function testPetFeedWithToken(): void
    {
        self::db()->query("INSERT INTO Grey_Pet (id_user, id_pet, name, corm, water, time_corm, time_water, rating, level, brak) VALUES ({$this->me}, 1, 'Бобик', 1, 1, 0, 0, 0, 0, 0)");
        $body = $this->get('?Pet', false)['body'];
        $this->assertMatchesRegularExpression('/\?Pet&corm&t=[0-9a-f]{64}&once=([0-9a-f]{64})/', $body);
        preg_match('/\?Pet&corm&t=[0-9a-f]{64}&once=([0-9a-f]{64})/', $body, $match);
        $this->get('?Pet&corm' . $this->token() . '&once=' . $match[1], false);
        $this->assertGreaterThan(0, (int)$this->dbValue('SELECT time_corm FROM Grey_Pet WHERE id_user = ?', [$this->me]));
    }
}
