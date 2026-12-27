<?php
require_once __DIR__.'/../Support/ManualFoodLinks.php';
// SEC-05.07: ссылки-действия садов (?mytreefarm) требуют токен CSRF.
// Играем за t_mid (id 3): место 1 с деревом и накопленным доходом, места 2–4 пустые.

final class CsrfGetTreefarmTest extends HttpTestCase
{
    use ManualFoodLinks;

    private function t(): string
    {
        $this->get('?mytreefarm'); // страница с ссылками-действиями отдаёт токен сессии
        return $this->csrfToken();
    }

    private function treegroundOnce(): string
    {
        $page=$this->get('?mytreefarm&new_petground');
        $this->assertMatchesRegularExpression('/&once=([a-f0-9]{64})/', $this->decodedLinks($page['body']));
        preg_match('/&once=([a-f0-9]{64})/', $this->decodedLinks($page['body']), $match);
        return $match[1];
    }

    private function incomeLink(): string
    {
        $page=$this->get('?mytreefarm',false)['body'];
        preg_match("~href=['\"](\\?mytreefarm&money=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }

    private function upgradeLink(bool $all): string
    {
        $page=$this->get('?mytreefarm&moderate',false)['body'];
        $key=$all?'level_all':'level';
        preg_match("~href=['\"](\\?mytreefarm&$key=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }

    private function saleLink(string $key): string
    {
        $page=$this->get('?mytreefarm&'.$key,false)['body'];
        preg_match("~href=['\"](\\?mytreefarm&".preg_quote($key,'~')."&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$this->decodedLinks($page),$match);
        self::assertNotEmpty($match);
        return $match[1];
    }

    private function purchaseLink(string $key): string
    {
        $page=$this->decodedLinks($this->get('?mytreefarm&'.$key,false)['body']);
        preg_match("~href=['\"](\\?mytreefarm&".preg_quote($key,'~')."&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }

    private function ground(int $id): array
    {
        return self::db()->query("SELECT * FROM `kolhoz_treeground` WHERE `id` = $id")->fetch_assoc();
    }

    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        self::db()->query("UPDATE `kolhoz_user` SET `level` = 99, `money` = 10000000 WHERE `id` = 3");
    }

    public function testMoneyNeedsToken(): void
    {
        $this->assertSame(403, $this->get('?mytreefarm&money=1', false)['code']);
        $this->assertSame('14400', $this->ground(1)['time_money2']);
        $this->get($this->incomeLink());
        // Между запросами накапливается новый доход; он ещё не образует следующий цикл.
        $this->assertLessThan(60, (int)$this->ground(1)['time_money2']);
    }

    public function testLevelNeedsToken(): void
    {
        $this->assertSame(403, $this->get('?mytreefarm&level=1', false)['code']);
        $this->assertSame('1', $this->ground(1)['level']);
        $this->get($this->upgradeLink(false));
        $this->assertSame('2', $this->ground(1)['level']);
    }

    public function testLevelAllNeedsToken(): void
    {
        $this->assertSame(403, $this->get('?mytreefarm&level_all=1', false)['code']);
        $this->assertSame('1', $this->ground(1)['level']);
        $this->get($this->upgradeLink(true));
        $this->assertSame('20', $this->ground(1)['level']);
    }

    public function testSellNeedsTokenOnlyOnConfirm(): void
    {
        $this->assertSame(200, $this->get('?mytreefarm&sell=1', false)['code']); // страница подтверждения
        $this->assertSame(403, $this->get('?mytreefarm&sell=1&ok', false)['code']);
        $this->assertSame('1', $this->ground(1)['id_pet']);
        $this->get($this->saleLink('sell=1'));
        $this->assertSame('0', $this->ground(1)['id_pet']);
    }

    public function testBuyNeedsTokenOnConfirm(): void
    {
        $this->assertSame(403, $this->get('?mytreefarm&buy=2&select=1&ok', false)['code']);
        $this->assertSame('0', $this->ground(2)['id_pet']);
        $this->get($this->purchaseLink('buy=2&select=1'));
        $this->assertSame('1', $this->ground(2)['id_pet']);
    }

    public function testNewGroundNeedsToken(): void
    {
        $count = fn() => (int)$this->dbValue('SELECT COUNT(*) FROM `kolhoz_treeground` WHERE `id_user` = 3');
        $before = $count();
        $this->assertSame(403, $this->get('?mytreefarm&new_petground&ok', false)['code']);
        $this->assertSame($before, $count());
        self::db()->query("UPDATE `kolhoz_user` SET `rubies` = 100000 WHERE `id` = 3");
        $once=$this->treegroundOnce();
        $this->get('?mytreefarm&new_petground&ok&t=' . $this->t().'&once='.$once);
        $this->assertSame($before + 1, $count());
    }

    public function testNewGroundSpendsRubiesOnlyWhenAffordable(): void
    {
        $count = fn() => (int)$this->dbValue('SELECT COUNT(*) FROM `kolhoz_treeground` WHERE `id_user` = 3');
        $before = $count();
        $token = $this->t();
        $once=$this->treegroundOnce();
        self::db()->query("UPDATE `kolhoz_user` SET `rubies` = 0 WHERE `id` = 3");
        $this->get('?mytreefarm&new_petground&ok&t=' . $token.'&once='.$once);
        $this->assertSame($before, $count());
        $this->assertSame(0, (int)$this->dbValue('SELECT `rubies` FROM `kolhoz_user` WHERE `id` = 3'));

        self::db()->query("UPDATE `kolhoz_user` SET `rubies` = 100000 WHERE `id` = 3");
        $this->get('?mytreefarm&new_petground&ok&t=' . $token.'&once='.$once);
        $this->assertSame($before + 1, $count());
        $this->assertLessThan(100000, (int)$this->dbValue('SELECT `rubies` FROM `kolhoz_user` WHERE `id` = 3'));
    }

    public function testBuyingTreeKeepsBalanceAndGroundWhenMoneyRunsOut(): void
    {
        $path=$this->purchaseLink('buy=2&select=1');
        self::db()->query("UPDATE `kolhoz_user` SET `money` = 0 WHERE `id` = 3");
        $this->get($path);
        $this->assertSame('0', $this->ground(2)['id_pet']);
        $this->assertSame(0, (int)$this->dbValue('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3'));
    }

    public function testBuyingAllTreesOnlyFillsVacantGrounds(): void
    {
        $path=$this->purchaseLink('buy_tree_all&select=1');
        $price = (int)$this->dbValue('SELECT `cena` FROM `kolhoz_tree` WHERE `id` = 1');
        $otherTree = (int)$this->dbValue('SELECT MIN(`id`) FROM `kolhoz_tree` WHERE `id` != 1');
        self::db()->query("UPDATE `kolhoz_treeground` SET `id_pet` = $otherTree WHERE `id` = 1");
        self::db()->query("UPDATE `kolhoz_user` SET `money` = " . ($price * 3) . " WHERE `id` = 3");
        $this->get($path);
        $this->assertSame((string)$otherTree, $this->ground(1)['id_pet']);
        $this->assertSame(0, (int)$this->dbValue('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3'));
        $this->assertSame('1', $this->ground(2)['id_pet']);
    }

    public function testBuyingAllTreesRejectsPartialBalance(): void
    {
        $path=$this->purchaseLink('buy_tree_all&select=1');
        $price = (int)$this->dbValue('SELECT `cena` FROM `kolhoz_tree` WHERE `id` = 1');
        self::db()->query("UPDATE `kolhoz_user` SET `money` = $price WHERE `id` = 3");
        $this->get($path);
        $this->assertSame('0', $this->ground(2)['id_pet']);
        $this->assertSame($price, (int)$this->dbValue('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3'));
    }

    public function testBuyAllConfirmationShowsTotalForEmptyPlaces(): void
    {
        self::db()->query("UPDATE `kolhoz_tree` SET `cena` = 123, `level` = 1 WHERE `id` = 1");
        self::db()->query("UPDATE `kolhoz_user` SET `money` = 369 WHERE `id` = 3");
        $page = $this->get('?mytreefarm&buy_tree_all&select=1');
        $this->assertStringContainsString('Стоимость покупки: 369 монет', $page['body']);
        $this->assertMatchesRegularExpression('/\?mytreefarm&buy_tree_all&select=1&ok&t=[0-9a-f]{64}&once=[0-9a-f]{64}"/', $this->decodedLinks($page['body']));
        $this->assertSame('0', $this->ground(2)['id_pet']);
        $this->assertSame(369, (int)$this->dbValue('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3'));

        self::db()->query("UPDATE `kolhoz_user` SET `money` = 368 WHERE `id` = 3");
        $page = $this->get('?mytreefarm&buy_tree_all&select=1');
        $this->assertStringContainsString('У Вас не хватает', $page['body']);
        $this->assertStringNotContainsString('?mytreefarm&buy_tree_all&select=1&ok', $page['body']);
    }

    public function testUpgradesDoNotSpendWhenBalanceIsInsufficient(): void
    {
        $token = $this->t();
        self::db()->query("UPDATE `kolhoz_user` SET `money` = 0 WHERE `id` = 3");
        $this->get($this->upgradeLink(false));
        $this->assertSame('1', $this->ground(1)['level']);
        $this->get($this->upgradeLink(true));
        $this->assertSame('1', $this->ground(1)['level']);
        $this->assertSame(0, (int)$this->dbValue('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3'));
    }

    public function testConfirmPagesHaveTokenInYesLink(): void
    {
        $this->assertMatchesRegularExpression('/\?mytreefarm&new_petground&ok&t=[0-9a-f]{64}&once=[0-9a-f]{64}"/', $this->decodedLinks($this->get('?mytreefarm&new_petground')['body']));
        $this->assertMatchesRegularExpression('/\?mytreefarm&sell=1&ok&t=[0-9a-f]{64}&once=[0-9a-f]{64}"/', $this->decodedLinks($this->get('?mytreefarm&sell=1')['body']));
        $this->assertMatchesRegularExpression('/\?mytreefarm&sell_all_t&ok&t=[0-9a-f]{64}&once=[0-9a-f]{64}"/', $this->decodedLinks($this->get('?mytreefarm&sell_all_t')['body']));
    }

    public function testSellAllAndBuyAllNeedToken(): void
    {
        $this->assertSame(403, $this->get('?mytreefarm&sell_all_t&ok', false)['code']);
        $this->assertSame('1', $this->ground(1)['id_pet']);
        $this->assertSame(403, $this->get('?mytreefarm&buy_tree_all&select=1&ok', false)['code']);
        $this->assertSame('0', $this->ground(2)['id_pet']);
    }

    public function testAllActionsAndCollapseNeedToken(): void
    {
        self::db()->query("UPDATE `kolhoz_user` SET `fooder` = 1, `conveyor` = 1, `conveyor2` = 1 WHERE `id` = 3");
        $this->assertSame(403, $this->get('?mytreefarm&ydob_all', false)['code']);
        $this->assertSame(403, $this->get('?mytreefarm&money_all', false)['code']);
        $this->assertSame(403, $this->get('?mytreefarm=sv', false)['code']);
        $this->assertSame(403, $this->get('?mytreefarm=rv', false)['code']);
    }

    public function testFertilizeNeedsToken(): void
    {
        self::db()->query("UPDATE `kolhoz_treeground` SET `time` = 0 WHERE `id` = 1");
        self::db()->query("INSERT INTO `kolhoz_warehouse` SET `id_user` = 3, `id_plant` = 1, `count` = 10");
        $wh = (int)$this->dbValue('SELECT MAX(`id`) FROM `kolhoz_warehouse`');
        $count = fn() => (int)$this->dbValue("SELECT `count` FROM `kolhoz_warehouse` WHERE `id` = $wh");
        $this->assertSame(403, $this->get("?mytreefarm&food=1&select=$wh", false)['code']);
        $this->assertSame(10, $count());
        $this->get($this->foodLink('mytreefarm', 1, $wh));
        $this->assertSame(7, $count());
    }
}
