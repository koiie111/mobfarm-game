<?php
// SEC-06.04.04: магазин техники и работники — вредоносный ввод в параметрах не ломает SQL и не меняет данные.

final class SqlPlaceholdersShopTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
    }

    private function snapshot(): array
    {
        return self::db()->query('SELECT `id`, `money`, `rubies`, `workman`, `trofim`, `gardener`, `iconka` FROM `kolhoz_user` ORDER BY `id`')->fetch_all(MYSQLI_ASSOC);
    }

    public function testHostileParamsDoNotChangeData(): void
    {
        $this->get('?shop');
        $t = $this->csrfToken();
        $before = $this->snapshot();
        $hostile = ["'", "\\", '%', "' OR 1=1 -- ", '0 OR 1=1', '"'];
        foreach ($hostile as $v) {
            $e = rawurlencode($v);
            foreach (['workman' => 'workmaner', 'trofim' => 'trofimok', 'gardener' => 'guardok', 'iconka' => 'x'] as $shop => $flag) {
                $r = $this->get("?shop=$shop&sell=$e&tim=$e&$flag&t=$t");
                $this->assertLessThan(500, $r['code'], "$shop sell=$v");
            }
        }
        $this->assertSame($before, $this->snapshot());
    }
}
