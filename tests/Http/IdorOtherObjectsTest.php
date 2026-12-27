<?php

// SEC-08.03.03.03.03: действия пасеки, виноградника и Элизиума не меняют чужие объекты.
final class IdorOtherObjectsTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        self::db()->query('CREATE TABLE IF NOT EXISTS kolhoz_paseka_belts (id INT AUTO_INCREMENT PRIMARY KEY, id_user INT, product INT DEFAULT 0, acceleration INT DEFAULT 0, start_time INT DEFAULT 0, end_time INT DEFAULT 0, results INT DEFAULT 0)');
        foreach (['paseka_time', 'med'] as $column) {
            if (!$this->dbValue("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'kolhoz_user' AND column_name = ?", [$column])) {
                self::db()->query("ALTER TABLE kolhoz_user ADD COLUMN `$column` INT NOT NULL DEFAULT 0");
            }
        }
        $this->setUser('t_mid', [
            'level' => 99, 'rubies' => 30000000, 'euro' => 10000,
            'elysium_open' => 1, 'paseka_time' => time() + 86400,
        ]);
        $this->loginAs('t_mid');
    }

    public function testForeignObjectsRemainUnchanged(): void
    {
        $owner = (int)$this->user('t_rich')['id'];
        $token = '&t=' . $this->csrfToken();
        $now = time();

        foreach ([
            ['kolhoz_paseka_belts', '?paseka'],
            ['kolhoz_vin', '?vin'],
            ['kolhoz_loc_money', '?elysium&location_one'],
            ['kolhoz_loc_rubies', '?elysium&location_two'],
        ] as [$table, $route]) {
            foreach (['product', 'acceleration', 'extraction'] as $action) {
                $this->dbExec(
                    "INSERT INTO `$table` (id_user, product, acceleration, start_time, end_time, results) VALUES (?, ?, 0, ?, ?, 0)",
                    [$owner, $action === 'product' ? 0 : 1, $now - 1000, $action === 'extraction' ? $now - 1 : $now + 86400]
                );
                $id = (int)self::db()->insert_id;
                $before = self::db()->query("SELECT * FROM `$table` WHERE id = $id")->fetch_assoc();
                $playerBefore = $this->user('t_mid');
                $this->get("$route&$action=$id$token", false);
                $after = self::db()->query("SELECT * FROM `$table` WHERE id = $id")->fetch_assoc();
                $playerAfter = $this->user('t_mid');

                $this->assertSame($before, $after, "$route&$action");
                foreach (['money', 'rubies', 'euro', 'med', 'rating'] as $currency) {
                    $this->assertSame($playerBefore[$currency], $playerAfter[$currency], "$route&$action: $currency");
                }
            }
        }
    }
}
