<?php
// SEC-06.04.02: погреб и склад — вредоносный ввод в параметрах не ломает SQL и не меняет данные.

final class SqlPlaceholdersCellarTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        self::db()->query("UPDATE `kolhoz_user` SET `level` = 99, `rubies` = 1000 WHERE `id` = 3");
    }

    private function snapshot(): array
    {
        return [
            self::db()->query('SELECT * FROM `kolhoz_polka2` ORDER BY `id`')->fetch_all(MYSQLI_ASSOC),
            self::db()->query('SELECT `id`, `money`, `rubies`, `last_plant2`, `last_soil2` FROM `kolhoz_user` ORDER BY `id`')->fetch_all(MYSQLI_ASSOC),
        ];
    }

    public function testHostileIdsDoNotChangeData(): void
    {
        $this->get('?mycellar');
        $t = $this->csrfToken();
        $before = $this->snapshot();
        $hostile = ["'", "\\", '%', "' OR 1=1 -- ", '0 OR 1=1', '"'];
        foreach ($hostile as $v) {
            $e = rawurlencode($v);
            foreach (['harvest2', 'water2', 'soil2', 'seat2', 'cultivator2'] as $act) {
                $r = $this->get("?mycellar&$act=$e&select=$e&t=$t");
                $this->assertLessThan(500, $r['code'], "$act=$v");
            }
            foreach (['change_plant2', 'change_soil2'] as $act) {
                $r = $this->get("?mycellar&$act&select=$e&t=$t");
                $this->assertLessThan(500, $r['code'], "$act select=$v");
            }
        }
        $this->assertSame($before, $this->snapshot());
    }
}
