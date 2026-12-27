<?php
require_once __DIR__.'/../Support/FieldSoilLinks.php';
// SEC-05.05: ссылки-действия погреба (?mycellar) требуют токен CSRF.
// Играем за t_mid (id 3): полка 1 с готовой заготовкой, полки 2–4 чистые.

final class CsrfGetCellarTest extends HttpTestCase
{
    use FieldSoilLinks;
    private function t(): string
    {
        $this->get('?mycellar'); // страница с ссылками-действиями отдаёт токен сессии
        return $this->csrfToken();
    }

    private function polka(int $id): array
    {
        return self::db()->query("SELECT * FROM `kolhoz_polka2` WHERE `id` = $id")->fetch_assoc();
    }

    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        self::db()->query("UPDATE `kolhoz_user` SET `level` = 99, `rubies` = 1000 WHERE `id` = 3");
    }

    public function testHarvestWithoutTokenIsRejected(): void
    {
        $this->assertSame(403, $this->get('?mycellar&harvest2=1', false)['code']);
        $this->assertSame('1', $this->polka(1)['id_plant2']);
    }

    public function testHarvestWithTokenWorks(): void
    {
        $recipe = $this->recipe();
        $this->assertGreaterThan(0, $recipe);
        $this->dbExec('UPDATE kolhoz_polka2 SET id_plant2=?, time=0 WHERE id=1 AND id_user=3', [$recipe]);
        $before = (int)$this->dbValue("SELECT COALESCE(SUM(count),0) FROM kolhoz_market WHERE id_user=3 AND id_plant2=? AND arena='0'", [$recipe]);
        $this->get($this->shelfAction('harvest2',1));
        $this->assertSame('0', $this->polka(1)['id_plant2']);
        $after = (int)$this->dbValue("SELECT COALESCE(SUM(count),0) FROM kolhoz_market WHERE id_user=3 AND id_plant2=? AND arena='0'", [$recipe]);
        $this->assertGreaterThan($before, $after, 'Урожай должен попасть на рынок');
    }

    private function shelfAction(string $key,int $id): string
    {
        $page=$this->get('?mycellar',false)['body'];
        preg_match("~href=['\"](\\?mycellar&".$key."=".$id."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }

    private function seatAction(int $shelf, int $recipe): string
    {
        $page=$this->get('?mycellar&seat2='.$shelf)['body'];
        preg_match("~href=['\"](\\?mycellar&seat2=".$shelf."&select=".$recipe."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$link);
        $this->assertNotEmpty($link); return $link[1];
    }

    private function recipe(): int
    {
        return (int)$this->dbValue('SELECT MIN(`id`) FROM `kolhoz_plant2`');
    }

    public function testSeatNeedsToken(): void
    {
        $r = $this->recipe();
        $this->assertSame(403, $this->get("?mycellar&seat2=2&select=$r", false)['code']);
        $this->assertSame('0', $this->polka(2)['id_plant2']);
        $this->get($this->seatAction(2, $r));
        $this->assertSame((string)$r, $this->polka(2)['id_plant2']);
    }

    public function testSeatChargesPriceAndRejectsInsufficientRubies(): void
    {
        $r = $this->recipe();
        $price = (int)$this->dbValue("SELECT `cena` FROM `kolhoz_plant2` WHERE `id` = $r");
        self::db()->query("UPDATE `kolhoz_user` SET `rubies` = " . ($price - 1) . " WHERE `id` = 3");
        $this->get($this->seatAction(2, $r));
        $this->assertSame('0', $this->polka(2)['id_plant2']);
        $this->assertSame((string)($price - 1), $this->user('t_mid')['rubies']);

        self::db()->query("UPDATE `kolhoz_user` SET `rubies` = $price WHERE `id` = 3");
        $this->get($this->seatAction(2, $r));
        $this->assertSame((string)$r, $this->polka(2)['id_plant2']);
        $this->assertSame('0', $this->user('t_mid')['rubies']);
    }

    public function testSeatUsesDiscountedPriceAtBalanceBoundary(): void
    {
        $recipe = $this->recipe();
        $this->dbExec('UPDATE kolhoz_plant2 SET cena=101 WHERE id=?', [$recipe]);
        $this->setUser('t_mid', ['seeder2'=>10, 'rubies'=>49]);
        $action = $this->seatAction(2, $recipe);
        $this->get($action);
        $this->assertSame('0', $this->polka(2)['id_plant2']);
        $this->assertSame('49', $this->user('t_mid')['rubies']);

        $this->setUser('t_mid', ['rubies'=>50]);
        $this->get($action);
        $this->assertSame((string)$recipe, $this->polka(2)['id_plant2']);
        $this->assertSame('0', $this->user('t_mid')['rubies']);
    }

    public function testMassCultivatorAddsExperienceForEveryShelf(): void
    {
        self::db()->query("UPDATE `kolhoz_polka2` SET `cultivator2` = '0', `time` = '0' WHERE `id` IN (2, 3)");
        self::db()->query("UPDATE `kolhoz_user` SET `rating` = '0', `cultivator2` = '1' WHERE `id` = 3");
        $this->get($this->shelfAction('cultivator2',2));
        $one = (float)$this->user('t_mid')['rating'];
        $this->assertGreaterThan(0, $one);
        self::db()->query("UPDATE `kolhoz_polka2` SET `cultivator2` = '0' WHERE `id` = 2");
        self::db()->query("UPDATE `kolhoz_user` SET `rating` = '0' WHERE `id` = 3");
        $page=$this->get('?mycellar',false)['body'];
        preg_match("~href=['\"](\?mycellar&cultivator_all2&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$link);
        $this->assertNotEmpty($link);
        $this->get($link[1]);
        $this->assertEqualsWithDelta($one * 2, (float)$this->user('t_mid')['rating'], 0.001);
    }

    public function testSoilChargesPriceBeforeChangingShelf(): void
    {
        $soil = (int)$this->dbValue('SELECT MIN(`id`) FROM `kolhoz_soil2`');
        $price = (int)$this->dbValue("SELECT `cena` FROM `kolhoz_soil2` WHERE `id` = $soil");
        $recipe = $this->recipe();
        $this->assertGreaterThan(0, $recipe);
        $this->dbExec("UPDATE `kolhoz_polka2` SET `id_plant2` = ?, `time` = 2000000000, `time_soil2` = 0, `soil2` = '0' WHERE `id` = 2", [$recipe]);
        self::db()->query("UPDATE `kolhoz_user` SET `money` = " . ($price - 1) . " WHERE `id` = 3");
        $this->get($this->fieldSoilLink(true,'soil2=2',$soil));
        $this->assertSame('0', $this->polka(2)['soil2']);
        $this->assertSame((string)($price - 1), $this->user('t_mid')['money']);

        self::db()->query("UPDATE `kolhoz_user` SET `money` = $price WHERE `id` = 3");
        $this->get($this->fieldSoilLink(true,'soil2=2',$soil));
        $this->assertSame('1', $this->polka(2)['soil2']);
        $this->assertSame('0', $this->user('t_mid')['money']);
    }

    public function testCultivatorNeedsToken(): void
    {
        self::db()->query("UPDATE `kolhoz_polka2` SET `cultivator2` = '0' WHERE `id` = 3");
        $this->assertSame(403, $this->get('?mycellar&cultivator2=3', false)['code']);
        $this->assertSame('0', $this->polka(3)['cultivator2']);
        $this->get($this->shelfAction('cultivator2',3));
        $this->assertSame('1', $this->polka(3)['cultivator2']);
    }

    public function testNewPolkaNeedsToken(): void
    {
        $count = fn() => (int)$this->dbValue('SELECT COUNT(*) FROM `kolhoz_polka2` WHERE `id_user` = 3');
        $before = $count();
        $this->assertSame(403, $this->get('?mycellar&new_polka2&ok', false)['code']);
        $this->assertSame($before, $count());
        $page=$this->get('?mycellar&new_polka2')['body'];
        preg_match('~href="(\?mycellar&new_polka2&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$page,$link);
        $this->assertNotEmpty($link);
        $this->get($link[1]);
        $this->assertSame($before + 1, $count());
        $this->assertSame('990', $this->user('t_mid')['rubies']);
    }

    public function testNewPolkaDoesNotSpendWhenBalanceIsInsufficient(): void
    {
        self::db()->query("UPDATE `kolhoz_user` SET `rubies` = 0 WHERE `id` = 3");
        $before = (int)$this->dbValue('SELECT COUNT(*) FROM `kolhoz_polka2` WHERE `id_user` = 3');
        $page=$this->get('?mycellar&new_polka2')['body'];
        preg_match('~href="(\?mycellar&new_polka2&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$page,$link);
        $this->assertNotEmpty($link);
        $this->get($link[1]);
        $this->assertSame($before, (int)$this->dbValue('SELECT COUNT(*) FROM `kolhoz_polka2` WHERE `id_user` = 3'));
        $this->assertSame('0', $this->user('t_mid')['rubies']);
    }

    public function testConfirmPagesHaveTokenInYesLink(): void
    {
        $this->assertMatchesRegularExpression('/\?mycellar&new_polka2&ok&t=[0-9a-f]{64}&once=[0-9a-f]{64}"/', $this->get('?mycellar&new_polka2')['body']);
        $this->assertMatchesRegularExpression('/\?mycellar&clean_polks&ok&t=[0-9a-f]{64}&once=[0-9a-f]{64}"/', $this->get('?mycellar&clean_polks')['body']);
    }

    public function testCleanPolksNeedsToken(): void
    {
        $this->assertSame(403, $this->get('?mycellar&clean_polks&ok', false)['code']);
        $this->assertSame('1', $this->polka(1)['id_plant2']);
        $page=$this->get('?mycellar&clean_polks')['body'];
        preg_match('~href="(\?mycellar&clean_polks&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$page,$link);
        $this->assertNotEmpty($link);
        $this->get($link[1]);
        $this->assertSame('0', $this->polka(1)['id_plant2']);
    }

    public function testChangeRecipeAndCollapseNeedToken(): void
    {
        $r = $this->recipe();
        $this->assertSame(403, $this->get("?mycellar&change_plant2&select=$r", false)['code']);
        $this->assertSame(403, $this->get('?mycellar=sv', false)['code']);
        $page=$this->get('?mycellar&change_plant2',false)['body'];
        preg_match("~href=['\"](\\?mycellar&change_plant2&select=".$r."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        $this->get($match[1]);
        $this->assertSame((string)$r, (string)$this->user('t_mid')['last_plant2']);
    }
}
