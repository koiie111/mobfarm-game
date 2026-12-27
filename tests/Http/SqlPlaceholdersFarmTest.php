<?php
// SEC-06.04.03: загоны и сады — вредоносный ввод в параметрах не ломает SQL и не меняет данные.

final class SqlPlaceholdersFarmTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
    }

    private function snapshot(): array
    {
        return [
            self::db()->query('SELECT `id`, `id_user`, `id_pet`, `level` FROM `kolhoz_petground` ORDER BY `id`')->fetch_all(MYSQLI_ASSOC),
            self::db()->query('SELECT `id`, `id_user`, `id_pet`, `level` FROM `kolhoz_treeground` ORDER BY `id`')->fetch_all(MYSQLI_ASSOC),
            self::db()->query('SELECT `id`, `money`, `rubies` FROM `kolhoz_user` ORDER BY `id`')->fetch_all(MYSQLI_ASSOC),
        ];
    }

    public function testHostileIdsDoNotChangeData(): void
    {
        $this->get('?mypetfarm');
        $t = $this->csrfToken();
        $before = $this->snapshot();
        $hostile = ["'", "\\", '%', "' OR 1=1 -- ", '0 OR 1=1', '"'];
        foreach ($hostile as $v) {
            $e = rawurlencode($v);
            foreach (['mypetfarm' => ['buy', 'sell', 'food', 'money', 'level', 'level_all'],
                      'mytreefarm' => ['buy', 'sell', 'food', 'money', 'level', 'level_all']] as $page => $acts) {
                foreach ($acts as $act) {
                    $r = $this->get("?$page&$act=$e&select=$e&t=$t");
                    $this->assertLessThan(500, $r['code'], "$page $act=$v");
                }
            }
        }
        $this->assertSame($before, $this->snapshot());
    }
}
