<?php
// SEC-06.04.05: друзья, чёрный список, колхоз, профиль — вредоносный ввод не ломает SQL и не меняет чужие данные.

final class SqlPlaceholdersCollectiveTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
    }

    private function snapshot(): array
    {
        $db = self::db();
        return [
            $db->query('SELECT `id`, `money`, `rubies`, `status`, `dostup` FROM `kolhoz_user` ORDER BY `id`')->fetch_all(MYSQLI_ASSOC),
            $db->query('SELECT `id`, `name`, `titleText` FROM `kolhoz_collective` ORDER BY `id`')->fetch_all(MYSQLI_ASSOC),
            $db->query('SELECT COUNT(*) FROM `kolhoz_friends`')->fetch_row(),
            $db->query('SELECT COUNT(*) FROM `kolhoz_blacklist`')->fetch_row(),
        ];
    }

    public function testHostileParamsDoNotChangeData(): void
    {
        $this->get('?friends');
        $t = $this->csrfToken();
        $before = $this->snapshot();
        foreach (["'", "\\", '%', "' OR 1=1 -- ", '0 OR 1=1', '"'] as $v) {
            $e = rawurlencode($v);
            foreach (["?friends&blacklist=$e", "?blacklist&friend=$e", "?collective=$e&club=$e", "?selsovet&otv=$e", "?mycollective&otv=$e", "?collective=$e&gaz=$e"] as $url) {
                $r = $this->get("$url&t=$t");
                $this->assertLessThan(500, $r['code'], "$url");
            }
        }
        $this->assertSame($before, $this->snapshot());
    }
}
