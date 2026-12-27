<?php
require_once __DIR__.'/../Support/ManualFoodLinks.php';
// SEC-05.06: ссылки-действия загонов (?mypetfarm) требуют токен CSRF.
// Играем за t_mid (id 3): загон 1 с животным и накопленным доходом, загоны 2–4 пустые.

final class CsrfGetPetfarmTest extends HttpTestCase
{
    use ManualFoodLinks;

    private function t(): string
    {
        $this->get('?mypetfarm'); // страница с ссылками-действиями отдаёт токен сессии
        return $this->csrfToken();
    }

    private function petgroundOnce(): string
    {
        $page=$this->get('?mypetfarm&new_petground');
        $this->assertMatchesRegularExpression('/&once=([a-f0-9]{64})/', $this->decodedLinks($page['body']));
        preg_match('/&once=([a-f0-9]{64})/', $this->decodedLinks($page['body']), $match);
        return $match[1];
    }

    private function incomeLink(): string
    {
        $page=$this->get('?mypetfarm',false)['body'];
        preg_match("~href=['\"](\\?mypetfarm&money=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }

    private function upgradeLink(bool $all): string
    {
        $page=$this->get('?mypetfarm&moderate',false)['body'];
        $key=$all?'level_all':'level';
        preg_match("~href=['\"](\\?mypetfarm&$key=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }

    private function saleLink(string $key): string
    {
        $page=$this->get('?mypetfarm&'.$key,false)['body'];
        preg_match("~href=['\"](\\?mypetfarm&".preg_quote($key,'~')."&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$this->decodedLinks($page),$match);
        self::assertNotEmpty($match);
        return $match[1];
    }

    private function purchaseLink(string $key): string
    {
        $page=$this->decodedLinks($this->get('?mypetfarm&'.$key,false)['body']);
        preg_match("~href=['\"](\\?mypetfarm&".preg_quote($key,'~')."&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }

    private function ground(int $id): array
    {
        return self::db()->query("SELECT * FROM `kolhoz_petground` WHERE `id` = $id")->fetch_assoc();
    }

    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        self::db()->query("UPDATE `kolhoz_user` SET `level` = 99, `money` = 10000000 WHERE `id` = 3");
    }

    public function testMoneyNeedsToken(): void
    {
        $this->assertSame(403, $this->get('?mypetfarm&money=1', false)['code']);
        $this->get($this->incomeLink());
        $this->assertSame('0', $this->ground(1)['time_money2']);
    }

    public function testCollectingIncomePreservesInterveningBalance(): void
    {
        $before = (float)$this->dbValue('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3');
        self::db()->query("UPDATE `kolhoz_petground` SET `time_money2` = 14400 WHERE `id` = 1");
        $this->get($this->incomeLink());
        $first = (float)$this->dbValue('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3');
        self::db()->query("UPDATE `kolhoz_petground` SET `time_money2` = 14400 WHERE `id` = 1");
        $this->get($this->incomeLink());
        $second = (float)$this->dbValue('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3');
        $this->assertGreaterThan($before, $first);
        $this->assertEqualsWithDelta(2 * ($first - $before), $second - $before, 0.01);
    }

    public function testLevelNeedsToken(): void
    {
        $this->assertSame(403, $this->get('?mypetfarm&level=1', false)['code']);
        $this->assertSame('1', $this->ground(1)['level']);
        $this->get($this->upgradeLink(false));
        $this->assertSame('2', $this->ground(1)['level']);
    }

    public function testLevelAllNeedsToken(): void
    {
        $this->assertSame(403, $this->get('?mypetfarm&level_all=1', false)['code']);
        $this->assertSame('1', $this->ground(1)['level']);
        $this->get($this->upgradeLink(true));
        $this->assertSame('20', $this->ground(1)['level']);
    }

    public function testSellNeedsTokenOnlyOnConfirm(): void
    {
        $this->assertSame(200, $this->get('?mypetfarm&sell=1', false)['code']); // страница подтверждения
        $this->assertSame(403, $this->get('?mypetfarm&sell=1&ok', false)['code']);
        $this->assertSame('1', $this->ground(1)['id_pet']);
        $this->get($this->saleLink('sell=1'));
        $this->assertSame('0', $this->ground(1)['id_pet']);
    }

    public function testSellingAnimalsAddsBothPayments(): void
    {
        $pet = (int)$this->ground(1)['id_pet'];
        $price = (int)$this->dbValue("SELECT `cena` FROM `kolhoz_pet` WHERE `id` = $pet");
        self::db()->query("UPDATE `kolhoz_petground` SET `id_pet` = $pet WHERE `id` = 2");
        self::db()->query("UPDATE `kolhoz_user` SET `money` = 0 WHERE `id` = 3");
        $token = $this->t();
        $this->get($this->saleLink('sell=1'));
        $this->get($this->saleLink('sell=2'));
        $this->assertEquals($price, $this->dbValue('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3'));
    }

    public function testSellAllUsesEachAnimalsPrice(): void
    {
        $firstPet = (int)$this->ground(1)['id_pet'];
        $secondPet = (int)$this->dbValue("SELECT `id` FROM `kolhoz_pet` WHERE `id` != $firstPet ORDER BY `cena` DESC LIMIT 1");
        $firstPrice = (int)$this->dbValue("SELECT `cena` FROM `kolhoz_pet` WHERE `id` = $firstPet");
        $secondPrice = (int)$this->dbValue("SELECT `cena` FROM `kolhoz_pet` WHERE `id` = $secondPet");
        self::db()->query("UPDATE `kolhoz_petground` SET `id_pet` = $secondPet WHERE `id` = 2");
        self::db()->query("UPDATE `kolhoz_user` SET `money` = 0 WHERE `id` = 3");
        $this->get($this->saleLink('sell_all'));
        $this->assertEquals(($firstPrice + $secondPrice) / 2, $this->dbValue('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3'));
    }

    public function testBuyNeedsTokenOnConfirm(): void
    {
        $pet = (int)$this->dbValue('SELECT MIN(`id`) FROM `kolhoz_pet`');
        $this->assertSame(403, $this->get("?mypetfarm&buy=2&select=$pet&ok", false)['code']);
        $this->assertSame('0', $this->ground(2)['id_pet']);
        $this->get($this->purchaseLink("buy=2&select=$pet"));
        $this->assertSame((string)$pet, $this->ground(2)['id_pet']);
    }

    public function testBuyAllConfirmationShowsTotalForEmptyPlaces(): void
    {
        self::db()->query("UPDATE `kolhoz_pet` SET `cena` = 123, `level` = 1 WHERE `id` = 1");
        $page = $this->get('?mypetfarm&buy_all&select=1');
        $this->assertStringContainsString('Стоимость покупки: 369 монет', $page['body']);
    }

    public function testBuyAllRejectsBalanceForOnlyOneAnimal(): void
    {
        $pet = (int)$this->dbValue('SELECT MIN(`id`) FROM `kolhoz_pet`');
        $price = (int)$this->dbValue("SELECT `cena` FROM `kolhoz_pet` WHERE `id` = $pet");
        $path=$this->purchaseLink("buy_all&select=$pet");
        self::db()->query("UPDATE `kolhoz_user` SET `money` = $price WHERE `id` = 3");
        $this->get($path);
        $this->assertSame('0', $this->ground(2)['id_pet']);
        $this->assertSame((string)$price, test_amount($this->dbValue('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3')));
    }

    public function testLevelRejectsInsufficientBalance(): void
    {
        self::db()->query("UPDATE `kolhoz_user` SET `money` = 0 WHERE `id` = 3");
        $this->get($this->upgradeLink(false));
        $this->assertSame('1', $this->ground(1)['level']);
        $this->assertSame('0', test_amount($this->dbValue('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3')));
    }

    public function testLevelAllRejectsInsufficientBalance(): void
    {
        self::db()->query("UPDATE `kolhoz_user` SET `money` = 2000 WHERE `id` = 3");
        $this->get($this->upgradeLink(true));
        $this->assertSame('1', $this->ground(1)['level']);
        $this->assertSame('2000', test_amount($this->dbValue('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3')));
    }

    public function testSingleBuySpendsExactPrice(): void
    {
        $pet = (int)$this->dbValue('SELECT MIN(`id`) FROM `kolhoz_pet`');
        $price = (int)$this->dbValue("SELECT `cena` FROM `kolhoz_pet` WHERE `id` = $pet");
        self::db()->query("UPDATE `kolhoz_user` SET `money` = $price WHERE `id` = 3");
        $this->get($this->purchaseLink("buy=2&select=$pet"));
        $this->assertSame((string)$pet, $this->ground(2)['id_pet']);
        $this->assertSame('0', test_amount($this->dbValue('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3')));
    }

    public function testNewPetgroundNeedsToken(): void
    {
        $count = fn() => (int)$this->dbValue('SELECT COUNT(*) FROM `kolhoz_petground` WHERE `id_user` = 3');
        $before = $count();
        $this->assertSame(403, $this->get('?mypetfarm&new_petground&ok', false)['code']);
        $this->assertSame($before, $count());
        self::db()->query("UPDATE `kolhoz_user` SET `rubies` = 100000 WHERE `id` = 3");
        $once=$this->petgroundOnce();
        $this->get('?mypetfarm&new_petground&ok&t=' . $this->t().'&once='.$once);
        $this->assertSame($before + 1, $count());
    }

    public function testNewPetgroundSpendsRubiesAndRejectsInsufficientBalance(): void
    {
        $count = fn() => (int)$this->dbValue('SELECT COUNT(*) FROM `kolhoz_petground` WHERE `id_user` = 3');
        $before = $count();
        $once=$this->petgroundOnce();
        self::db()->query("UPDATE `kolhoz_user` SET `rubies` = 0 WHERE `id` = 3");
        $this->get('?mypetfarm&new_petground&ok&t=' . $this->t().'&once='.$once);
        $this->assertSame($before, $count());
        self::db()->query("UPDATE `kolhoz_user` SET `rubies` = 100000 WHERE `id` = 3");
        $this->get('?mypetfarm&new_petground&ok&t=' . $this->t().'&once='.$once);
        $this->assertSame($before + 1, $count());
        $this->assertLessThan(100000, (int)$this->dbValue('SELECT `rubies` FROM `kolhoz_user` WHERE `id` = 3'));
    }

    public function testConfirmPagesHaveTokenInYesLink(): void
    {
        $this->assertMatchesRegularExpression('/\?mypetfarm&new_petground&ok&t=[0-9a-f]{64}&once=[0-9a-f]{64}"/', $this->decodedLinks($this->get('?mypetfarm&new_petground')['body']));
        $this->assertMatchesRegularExpression('/\?mypetfarm&sell=1&ok&t=[0-9a-f]{64}&once=[0-9a-f]{64}"/', $this->decodedLinks($this->get('?mypetfarm&sell=1')['body']));
        $this->assertMatchesRegularExpression('/\?mypetfarm&sell_all&ok&t=[0-9a-f]{64}&once=[0-9a-f]{64}"/', $this->decodedLinks($this->get('?mypetfarm&sell_all')['body']));
    }

    public function testSellAllAndBuyAllNeedToken(): void
    {
        $this->assertSame(403, $this->get('?mypetfarm&sell_all&ok', false)['code']);
        $this->assertSame('1', $this->ground(1)['id_pet']);
        $pet = (int)$this->dbValue('SELECT MIN(`id`) FROM `kolhoz_pet`');
        $this->assertSame(403, $this->get("?mypetfarm&buy_all&select=$pet&ok", false)['code']);
        $this->assertSame('0', $this->ground(2)['id_pet']);
    }

    public function testFeedAndCollapseNeedToken(): void
    {
        self::db()->query("UPDATE `kolhoz_user` SET `fooder` = 1, `conveyor` = 1 WHERE `id` = 3");
        $this->assertSame(403, $this->get('?mypetfarm&food_all', false)['code']);
        $this->assertSame(403, $this->get('?mypetfarm&money_all', false)['code']);
        $this->assertSame(403, $this->get('?mypetfarm=sv', false)['code']);
    }

    public function testFeedNeedsToken(): void
    {
        self::db()->query("UPDATE `kolhoz_petground` SET `time` = 0 WHERE `id` = 1");
        self::db()->query("INSERT INTO `kolhoz_warehouse` SET `id_user` = 3, `id_plant` = 1, `count` = 10");
        $wh = (int)$this->dbValue('SELECT MAX(`id`) FROM `kolhoz_warehouse`');
        $count = fn() => (int)$this->dbValue("SELECT `count` FROM `kolhoz_warehouse` WHERE `id` = $wh");
        $this->assertSame(403, $this->get("?mypetfarm&food=1&select=$wh", false)['code']);
        $this->assertSame(10, $count());
        $this->get($this->foodLink('mypetfarm', 1, $wh));
        $this->assertSame(7, $count());
    }

    public function testFeedingAddsExperienceAndNoFoodAddsNone(): void
    {
        self::db()->query("UPDATE `kolhoz_user` SET `fooder` = 1, `rating` = 100 WHERE `id` = 3");
        self::db()->query("UPDATE `kolhoz_petground` SET `time` = 0 WHERE `id` = 1");
        self::db()->query("INSERT INTO `kolhoz_warehouse` SET `id_user` = 3, `id_plant` = 1, `count` = 3");
        $wh = (int)$this->dbValue('SELECT MAX(`id`) FROM `kolhoz_warehouse`');
        $this->get($this->foodLink('mypetfarm', 1, $wh));
        $afterFeed = (float)$this->dbValue('SELECT `rating` FROM `kolhoz_user` WHERE `id` = 3');
        $this->assertGreaterThan(100, $afterFeed);
        self::db()->query("UPDATE `kolhoz_petground` SET `time` = 0 WHERE `id` = 1");
        $this->get($this->foodLink('mypetfarm'));
        $this->assertEquals($afterFeed, $this->dbValue('SELECT `rating` FROM `kolhoz_user` WHERE `id` = 3'));
    }
}
