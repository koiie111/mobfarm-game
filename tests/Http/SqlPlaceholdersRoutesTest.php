<?php
// SEC-06.04.07: остальные активные маршруты (админка, квесты, рынок, склад, подарки, профили) — вредоносный ввод не ломает SQL и не меняет данные.
require_once __DIR__ . '/HttpTestCase.php';

final class SqlPlaceholdersRoutesTest extends HttpTestCase
{
    private const HOSTILE = ["'", "\\", '%', "' OR 1=1 -- ", '0 OR 1=1', '"'];

    protected function setUp(): void
    {
        self::resetDb();
    }

    private function snapshot(): array
    {
        $db = self::db();
        $res = [$db->query('SELECT `id`, `nick`, `money`, `rubies`, `status`, `level` FROM `kolhoz_user` ORDER BY `id`')->fetch_all(MYSQLI_ASSOC)];
        foreach (['kolhoz_gift', 'kolhoz_gift_cat', 'kolhoz_plant', 'kolhoz_pet', 'kolhoz_tree', 'kolhoz_soil', 'kolhoz_mail'] as $t) {
            $res[] = $db->query("SELECT COUNT(*) FROM `$t`")->fetch_row();
        }
        return $res;
    }

    public function testHostileParamsInPlayerRoutes(): void
    {
        $this->loginAs('t_mid');
        $this->get('?myfarm');
        $t = $this->csrfToken();
        $before = $this->snapshot();
        foreach (self::HOSTILE as $v) {
            $e = rawurlencode($v);
            foreach (["?user=$e", "?uf=$e", "?upf=$e", "?uo=$e", "?uc=$e", "?uw=$e", "?presents=$e", "?quest&add=$e", "?quest&sort=$e", "?market&buy=$e", "?warehouse&sell=$e", "?comp=$e", "?arena&list&result=$e"] as $url) {
                $r = $this->get("$url&t=$t", false);
                $this->assertLessThan(500, $r['code'], $url);
            }
        }
        $this->assertSame($before, $this->snapshot());
    }

    public function testHostileParamsInAdmin(): void
    {
        $this->loginAs('t_admin');
        $this->get('?admin');
        $t = $this->csrfToken();
        $before = $this->snapshot();
        foreach (self::HOSTILE as $v) {
            $e = rawurlencode($v);
            foreach (['pets', 'plants', 'fish', 'trees', 'recipes', 'soils', 'users', 'collectives', 'levels', 'gifts', 'gos', 'podarok', 'spam_log'] as $page) {
                foreach (["?admin=$page&edit=$e", "?admin=$page&cat=$e"] as $url) {
                    $r = $this->get("$url&t=$t", false);
                    $this->assertLessThan(500, $r['code'], $url);
                }
            }
        }
        $this->assertSame($before, $this->snapshot());
    }

    public function testHostileNameSavedAsText(): void
    {
        $this->loginAs('t_admin');
        $this->get('?admin');
        $this->extraHeaders = ['Referer: ' . TEST_BASE . '/?admin=gifts'];
        $name = "O'Brien \\ \" ; DROP TABLE kolhoz_gift_cat; --";
        $r = $this->post('?admin=gifts&add', ['name' => $name, 'ok' => 1], false);
        $this->assertLessThan(500, $r['code']);
        $this->assertSame($name, $this->dbValue('SELECT `name` FROM `kolhoz_gift_cat` WHERE `name` = ?', [$name]));
    }
}
