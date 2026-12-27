<?php
// SEC-06.04.06: почта, форум, чат, жалобы, тикеты, смайлы — вредоносный ввод не ломает SQL и не меняет данные.

final class SqlPlaceholdersMailForumTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
    }

    private function snapshot(): array
    {
        $db = self::db();
        $res = [$db->query('SELECT `id`, `money`, `rubies`, `status` FROM `kolhoz_user` ORDER BY `id`')->fetch_all(MYSQLI_ASSOC)];
        foreach (['kolhoz_mail', 'kolhoz_forum', 'kolhoz_chat', 'kolhoz_jalob', 'kolhoz_tikets', 'kolhoz_smiles'] as $t) {
            $res[] = $db->query("SELECT COUNT(*) FROM `$t`")->fetch_row();
        }
        return $res;
    }

    public function testHostileParamsDoNotChangeData(): void
    {
        $this->get('?mail');
        $t = $this->csrfToken();
        $before = $this->snapshot();
        foreach (["'", "\\", '%', "' OR 1=1 -- ", '0 OR 1=1', '"'] as $v) {
            $e = rawurlencode($v);
            foreach (["?mail&msg=$e", "?mail&del=$e", "?mail&new_msg=$e", "?mail&history=$e", "?forum=$e", "?forum=$e&del_komm=$e", "?forum&up=$e", "?forum&down=$e", "?chat=$e", "?chat=$e&otv=$e", "?chat&up=$e", "?jalob&go=$e", "?jalob&deletej=$e", "?tikets&id=$e", "?tikets&deletej=$e", "?smiles&delete=$e", "?smiles&edit=$e"] as $url) {
                $r = $this->get("$url&t=$t", false);
                $this->assertLessThan(500, $r['code'], $url);
            }
        }
        $this->assertSame($before, $this->snapshot());
    }

    public function testHostileNickInMailDoesNotBreakSql(): void
    {
        $before = $this->snapshot();
        foreach (["'", "' OR 1=1 -- ", '\\', '"'] as $v) {
            $r = $this->post('?mail&new_msg&ok', ['nick' => $v, 'msg' => $v], false);
            $this->assertLessThan(500, $r['code']);
        }
        $this->assertSame($before, $this->snapshot());
    }
}
