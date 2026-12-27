<?php
// SEC-05.09: подтверждения открываются без токена, покупки требуют токен сессии.

use PHPUnit\Framework\Attributes\DataProvider;

final class CsrfGetShopTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        // Отключаем автоматических работников, чтобы проверять точные суммы.
        $this->setUser('t_mid', ['gardener' => 0, 'garden_time' => 0, 'rubies' => 100000, 'zkl' => 10]);
        $this->loginAs('t_mid');
    }

    private function confirm(string $path, string $action = 'ok'): string
    {
        $r = $this->get($path);
        $this->assertSame(200, $r['code']);
        $this->assertMatchesRegularExpression('/' . preg_quote($path . '&' . $action, '/') . '&t=[a-f0-9]{64}/', $this->decodedLinks($r['body']));
        if (preg_match('/'.preg_quote($path.'&'.$action,'/').'&t=([a-f0-9]{64})&once=([a-f0-9]{64})/', $this->decodedLinks($r['body']), $m)) return '&t='.$m[1].'&once='.$m[2];
        return '&t=' . $this->csrfToken();
    }

    private function reject(string $path, array $fields): void
    {
        $before = array_intersect_key($this->user('t_mid'), array_flip($fields));
        foreach (['', '&t=wrong'] as $token) {
            $this->assertSame(403, $this->get($path . $token, false)['code'], $path);
            $this->assertSame($before, array_intersect_key($this->user('t_mid'), $before));
        }
    }

    public static function equipment(): array
    {
        $out = [];
        foreach (['flowerbed', 'fooder2', 'conveyor2', 'sponder', 'catchfish',
            'cultivator', 'cultivator2', 'seeder', 'seeder2', 'harvester', 'harvester2',
            'irregate', 'soiler', 'conveyor', 'fooder'] as $name) {
            $out[$name] = [$name, $name];
        }
        foreach (['f'] as $prefix) {
            foreach (['cultivator', 'seeder', 'harvester', 'irregate', 'soiler'] as $name) {
                $out[$prefix . '_' . $name] = [$prefix . '_' . $name, $name . '_' . $prefix];
            }
        }
        return $out;
    }

    #[DataProvider('equipment')]
    public function testEquipment(string $shop, string $column): void
    {
        $this->setUser('t_mid', [$column => 0]);
        $path = '?shop=' . $shop . '&level';
        $token = $this->confirm($path);
        $this->reject($path . '&ok', [$column, 'rubies']);
        $this->get($path . '&ok' . $token);
        $this->assertSame(1, (int)$this->user('t_mid')[$column]);
        $price = $shop === 'cultivator2' ? 10 : (in_array($shop, ['flowerbed', 'fooder2', 'conveyor2',
            'seeder', 'seeder2', 'harvester', 'harvester2', 'conveyor', 'fooder',
            'f_seeder', 'f_harvester'], true) ? 100 : 50);
        $this->assertSame(100000 - $price, (int)$this->user('t_mid')['rubies']);
    }

    #[DataProvider('equipment')]
    public function testEquipmentRequiresFunds(string $shop, string $column): void
    {
        $this->setUser('t_mid', [$column => 0, 'rubies' => 0]);
        $path='?shop='.$shop.'&level';
        $this->get($path.'&ok'.$this->confirm($path));
        $user = $this->user('t_mid');
        $this->assertSame(0, (int)$user[$column]);
        $this->assertSame(0, (int)$user['rubies']);
    }

    public function testFreeFlowerbedUpgradeRemainsAvailable(): void
    {
        // rl() возвращает нулевую цену для существующих уровней выше 11.
        $this->setUser('t_mid', ['flowerbed' => 12, 'rubies' => 0]);
        $path='?shop=flowerbed&level';
        $this->get($path.'&ok'.$this->confirm($path));
        $user = $this->user('t_mid');
        $this->assertSame(13, (int)$user['flowerbed']);
        $this->assertSame(0, (int)$user['rubies']);
    }

    public function testFreeFlowerbedUpgradeWithNegativeBalanceIsRejected(): void
    {
        // Воспроизводим исторический остаток до BUG-20 только в анонимной базе.
        $db=self::db();
        if (TEST_DB_NAME !== 'kolhoz_test' || $db->query('SELECT DATABASE()')->fetch_row()[0] !== 'kolhoz_test') {
            throw new RuntimeException('Изменение CHECK разрешено только в kolhoz_test');
        }
        if (!$db->query('ALTER TABLE kolhoz_user DROP CHECK ck_user_rubies_nonnegative')) throw new RuntimeException('Не удалось снять тестовый CHECK');
        try {
            $this->setUser('t_mid', ['flowerbed' => 12, 'rubies' => -1]);
            $path='?shop=flowerbed&level';
        $this->get($path.'&ok'.$this->confirm($path));
            $user = $this->user('t_mid');
            $this->assertSame(12, (int)$user['flowerbed']);
            $this->assertSame(-1, (int)$user['rubies']);
        } finally {
            try {
                if (!$db->query('UPDATE kolhoz_user SET rubies=0 WHERE id=3 AND rubies<0')) throw new RuntimeException('Не удалось восстановить тестовый баланс');
            } finally {
                if (!$db->query('ALTER TABLE kolhoz_user ADD CONSTRAINT ck_user_rubies_nonnegative CHECK (rubies >= 0)')) throw new RuntimeException('Не удалось восстановить тестовый CHECK');
            }
        }
    }

    public static function rentals(): array
    {
        return [
            ['hydropinics', 1, 'hydropinics_time', 'rubies', 5],
            ['scarecrow', 1, 'scarecrow_time', 'money', 1000],
            ['scarecrow', 2, 'scarecrow_time', 'rubies', 1],
            ['vetriak', 1, 'vetriak_time', 'money', 100000],
            ['vetriak', 2, 'vetriak_time', 'rubies', 3],
            ['talisman', 1, 'double_res', 'zkl', 1],
        ];
    }

    #[DataProvider('rentals')]
    public function testRental(string $shop, int $option, string $column, string $currency, int $price): void
    {
        $this->setUser('t_mid', [$column => 0, 'scarecrow_day' => 0, 'vetriak_day' => 0]);
        $path = '?shop=' . $shop . '&arend=' . $option;
        $token = $this->confirm($path);
        $before = (int)$this->user('t_mid')[$currency];
        $this->reject($path . '&ok', [$column, $currency, 'botanik', 'pugach']);
        $this->get($path . '&ok' . $token);
        $this->assertGreaterThan(time(), (int)$this->user('t_mid')[$column]);
        $this->assertSame($before - $price, (int)$this->user('t_mid')[$currency]);
    }

    #[DataProvider('rentals')]
    public function testRentalRequiresFunds(string $shop, int $option, string $column, string $currency, int $price): void
    {
        $this->setUser('t_mid', [$currency => $price - 1, $column => 0, 'scarecrow_day' => 0, 'vetriak_day' => 0]);
        $fields = [$column, $currency, 'botanik', 'pugach', 'scarecrow_day'];
        $before = array_intersect_key($this->user('t_mid'), array_flip($fields));
        if (in_array($shop, ['hydropinics','scarecrow','vetriak','talisman'], true)) {
            $this->setUser('t_mid', [$currency => $price]);
            $token=$this->confirm('?shop='.$shop.'&arend='.$option);
            $this->setUser('t_mid', [$currency => $price-1]);
            $this->get('?shop='.$shop.'&arend='.$option.'&ok'.$token, false);
        } else {
            $this->get('?shop=' . $shop . '&arend=' . $option . '&ok&t=' . $this->csrfToken());
        }
        $this->assertSame($before, array_intersect_key($this->user('t_mid'), $before));
    }

    public static function workers(): array
    {
        return [['workman', 'workmaner', 'workman_time', 14],
            ['trofim', 'trofimok', 'trofim_time', 14],
            ['gardener', 'guardok', 'garden_time', 3]];
    }

    #[DataProvider('workers')]
    public function testWorker(string $shop, string $action, string $column, int $price): void
    {
        $path = '?shop=' . $shop . '&sell=1&tim=1';
        $token = $this->confirm($path, $action);
        $this->reject($path . '&' . $action, [$shop, $column, 'rubies']);
        $this->get($path . '&' . $action . $token);
        $this->assertSame('1', (string)$this->user('t_mid')[$shop]);
        $this->assertGreaterThan(time(), (int)$this->user('t_mid')[$column]);
        $this->assertSame(100000 - $price, (int)$this->user('t_mid')['rubies']);
    }

    #[DataProvider('workers')]
    public function testWorkerRequiresFunds(string $shop, string $action, string $column, int $price): void
    {
        $this->setUser('t_mid', [$shop => 0, $column => 0, 'rubies' => $price - 1]);
        $path='?shop='.$shop.'&sell=1&tim=1';
        $this->get($path.'&'.$action.$this->confirm($path,$action));
        $user = $this->user('t_mid');
        $this->assertSame(0, (int)$user[$shop]);
        $this->assertSame(0, (int)$user[$column]);
        $this->assertSame($price - 1, (int)$user['rubies']);
    }

    public function testIcons(): void
    {
        $token = $this->confirm('?shop=iconka&sell=1');
        $page = $this->get('?shop=iconka&sell=1');
        self::assertMatchesRegularExpression('/&once=([a-f0-9]{64})/', $this->decodedLinks($page['body']));
        preg_match('/&once=([a-f0-9]{64})/', $this->decodedLinks($page['body']), $buy);
        $this->reject('?shop=iconka&sell=1&ok', ['iconka', 'rubies']);
        $this->get('?shop=iconka&sell=1&ok' . $token . '&once=' . $buy[1]);
        $this->assertSame(1, (int)$this->user('t_mid')['iconka']);
        $this->assertSame(99000, (int)$this->user('t_mid')['rubies']);
        $page=$this->get('?shop=iconka');
        self::assertMatchesRegularExpression('/\?shop=iconka&clean&t=[a-f0-9]{64}&once=([a-f0-9]{64})/', $this->decodedLinks($page['body']));
        preg_match('/\?shop=iconka&clean&t=[a-f0-9]{64}&once=([a-f0-9]{64})/', $this->decodedLinks($page['body']), $clean);
        $this->reject('?shop=iconka&clean', ['iconka', 'rubies']);
        $this->get('?shop=iconka&clean' . $token . '&once=' . $clean[1]);
        $this->assertEmpty($this->user('t_mid')['iconka']);
        $this->assertSame(98999, (int)$this->user('t_mid')['rubies']);
    }

    public function testIconResetRequiresRuby(): void
    {
        $this->setUser('t_mid', ['iconka' => 1, 'rubies' => 0]);
        $page=$this->get('?shop=iconka');
        self::assertMatchesRegularExpression('/&clean&t=[a-f0-9]{64}&once=([a-f0-9]{64})/', $this->decodedLinks($page['body']));
        preg_match('/&clean&t=[a-f0-9]{64}&once=([a-f0-9]{64})/', $this->decodedLinks($page['body']), $match);
        $this->get('?shop=iconka&clean&t=' . $this->csrfToken() . '&once=' . $match[1]);
        $this->assertSame(1, (int)$this->user('t_mid')['iconka']);
        $this->assertSame(0, (int)$this->user('t_mid')['rubies']);
    }

    public static function helicopters(): array
    {
        return [[1, 5000, 250], [2, 5000, 250], [3, 10000, 500], [4, 25000, 2500]];
    }

    #[DataProvider('helicopters')]
    public function testHelicopter(int $type, int $price, int $fuel): void
    {
        self::db()->query("UPDATE `kolhoz_collective` SET `rubies` = 100000, `tehnika` = 0 WHERE `id` = 1");
        self::db()->query("INSERT INTO `kolhoz_collective_heli` SET `id` = 1, `id_collective` = 1, `heli` = '0'");
        $path = '?shop=helicopter&' . $type . '&buy';
        $token = $this->confirm($path);
        foreach (['', '&t=wrong'] as $suffix) {
            $this->assertSame(403, $this->get($path . '&ok' . $suffix, false)['code']);
            $this->assertSame('0', $this->dbValue('SELECT heli FROM kolhoz_collective_heli WHERE id = 1'));
            $this->assertSame(100000, (int)$this->dbValue('SELECT rubies FROM kolhoz_collective WHERE id = 1'));
        }
        $this->get($path . '&ok' . $token);
        $this->assertSame((string)$type, $this->dbValue('SELECT heli FROM kolhoz_collective_heli WHERE id = 1'));
        $this->assertSame($fuel, (int)$this->dbValue('SELECT gaz FROM kolhoz_collective_heli WHERE id = 1'));
        $this->assertSame(100000 - $price, (int)$this->dbValue('SELECT rubies FROM kolhoz_collective WHERE id = 1'));
        $this->assertSame([1 => 500, 2 => 500, 3 => 1000, 4 => 3000][$type], (int)$this->dbValue('SELECT tehnika FROM kolhoz_collective WHERE id = 1'));
    }

    public function testHelicopterExchange(): void
    {
        self::db()->query('UPDATE `kolhoz_collective` SET `tehnika` = 0 WHERE `id` = 1');
        self::db()->query("INSERT INTO `kolhoz_collective_heli` (`id`, `id_collective`, `heli`) VALUES (1,1,'1'),(2,1,'2'),(3,1,'3')");
        $path = '?shop=helicopter&4&obmen';
        $token = $this->confirm($path);
        foreach (['', '&t=wrong'] as $suffix) {
            $this->assertSame(403, $this->get($path . '&ok' . $suffix, false)['code']);
            $this->assertSame('1,2,3', $this->dbValue('SELECT GROUP_CONCAT(heli ORDER BY id) FROM kolhoz_collective_heli'));
            $this->assertSame(10000, (int)$this->dbValue('SELECT rubies FROM kolhoz_collective WHERE id = 1'));
        }
        $this->get($path . '&ok' . $token);
        $this->assertSame('4,0,0', $this->dbValue('SELECT GROUP_CONCAT(heli ORDER BY id) FROM kolhoz_collective_heli'));
        $this->assertSame(5000, (int)$this->dbValue('SELECT rubies FROM kolhoz_collective WHERE id = 1'));
        $this->assertSame(3000, (int)$this->dbValue('SELECT tehnika FROM kolhoz_collective WHERE id = 1'));
    }

    public function testInsufficientFunds(): void
    {
        $this->setUser('t_mid', ['rubies' => 0, 'cultivator' => 0]);
        $path='?shop=cultivator&level';
        $this->get($path.'&ok'.$this->confirm($path));
        $this->assertSame(0, (int)$this->user('t_mid')['cultivator']);
        $this->assertSame(0, (int)$this->user('t_mid')['rubies']);
    }

    public function testBrokenIncubatorDoesNotCharge(): void
    {
        $this->setUser('t_mid', ['rubies' => 100]);
        $this->get('?shop=incubator&level&ok&t=' . $this->csrfToken(), false);
        $this->assertSame(100, (int)$this->user('t_mid')['rubies']);
    }

    public function testBrokenIncubatorStillRejectsMissingToken(): void
    {
        // В legacy-ветке incubator нет одноимённой колонки; её восстановление вне SEC-05.
        $this->reject('?shop=incubator&level&ok', ['rubies']);
        $this->reject('?shop=vetriak&arend=1&ok', ['vetriak_time', 'money']);
    }
}
