<?php

use PHPUnit\Framework\Attributes\DataProvider;

final class BulkSalePreviewPrecisionTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>99, 'sv'=>0, 'money'=>1000, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_mid');
    }

    public static function farms(): array
    {
        return [
            ['mypetfarm','kolhoz_petground','kolhoz_pet','sell_all'],
            ['mytreefarm','kolhoz_treeground','kolhoz_tree','sell_all_t'],
        ];
    }

    private function saleLink(string $route,string $action): string
    {
        $page=html_entity_decode($this->get('?'.$route.'&'.$action,false)['body'],ENT_QUOTES | ENT_HTML5,'UTF-8');
        preg_match("~href=['\"](\\?".$route.'&'.$action."&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }

    #[DataProvider('farms')]
    public function testOddPricePreviewMatchesActualCredit(string $route, string $ground, string $catalog, string $action): void
    {
        $id=(int)$this->dbValue("SELECT MIN(id) FROM `$catalog`");
        $slot=(int)$this->dbValue("SELECT MIN(id) FROM `$ground` WHERE id_user=3");
        $this->dbExec("UPDATE `$ground` SET id_pet=0 WHERE id_user=3");
        $this->dbExec("UPDATE `$ground` SET id_pet=? WHERE id=?", [$id,$slot]);
        $this->dbExec("UPDATE `$catalog` SET cena=101 WHERE id=?", [$id]);
        $page=$this->get('?'.$route.'&moderate', false);
        self::assertMatchesRegularExpression("~".$action."[^>]*>[^<]+</a> за .*?<span class='title'>50</span>~s",$page['body']);
        $this->get($this->saleLink($route,$action), false);
        self::assertSame(1050,(int)$this->user('t_mid')['money']);
        self::assertSame(0,(int)$this->dbValue("SELECT id_pet FROM `$ground` WHERE id=?",[$slot]));
    }

    #[DataProvider('farms')]
    public function testUnrepresentableSaleIsNotOffered(string $route, string $ground, string $catalog, string $action): void
    {
        $id=(int)$this->dbValue("SELECT MIN(id) FROM `$catalog`");
        $slot=(int)$this->dbValue("SELECT MIN(id) FROM `$ground` WHERE id_user=3");
        $this->dbExec("UPDATE `$ground` SET id_pet=0 WHERE id_user=3");
        $this->dbExec("UPDATE `$ground` SET id_pet=? WHERE id=?", [$id,$slot]);
        self::db()->query("ALTER TABLE `$catalog` MODIFY cena BIGINT DEFAULT 0");
        $this->dbExec("UPDATE `$catalog` SET cena='9007199254740992' WHERE id=?",[$id]);
        $page=$this->get('?'.$route.'&moderate', false);
        self::assertStringContainsString('Продажа всех сейчас недоступна', $page['body']);
        self::assertStringNotContainsString('?'.$route.'&'.($route==='mypetfarm'?'moderate&':'').$action, $page['body']);
        self::assertSame($id,(int)$this->dbValue("SELECT id_pet FROM `$ground` WHERE id=?",[$slot]));
    }

    #[DataProvider('farms')]
    public function testLargestAcceptedOddTotalMatchesActualCredit(string $route, string $ground, string $catalog, string $action): void
    {
        $id=(int)$this->dbValue("SELECT MIN(id) FROM `$catalog`");
        $slot=(int)$this->dbValue("SELECT MIN(id) FROM `$ground` WHERE id_user=3");
        $this->dbExec("UPDATE `$ground` SET id_pet=0 WHERE id_user=3");
        $this->dbExec("UPDATE `$ground` SET id_pet=? WHERE id=?", [$id,$slot]);
        self::db()->query("ALTER TABLE `$catalog` MODIFY cena BIGINT DEFAULT 0");
        $this->dbExec("UPDATE `$catalog` SET cena='9007199254740991' WHERE id=?",[$id]);
        $page=$this->get('?'.$route.'&moderate', false);
        self::assertMatchesRegularExpression("~".$action."[^>]*>[^<]+</a> за .*?<span class='title'>4503599627370495</span>~s",$page['body']);
        $this->get($this->saleLink($route,$action), false);
        self::assertSame('4503599627371495',rtrim(rtrim((string)$this->user('t_mid')['money'],'0'),'.'));
        self::assertSame(0,(int)$this->dbValue("SELECT id_pet FROM `$ground` WHERE id=?",[$slot]));
    }

    #[DataProvider('farms')]
    public function testZeroPayoutFollowsExistingHandler(string $route, string $ground, string $catalog, string $action): void
    {
        $id=(int)$this->dbValue("SELECT MIN(id) FROM `$catalog`");
        $slot=(int)$this->dbValue("SELECT MIN(id) FROM `$ground` WHERE id_user=3");
        $this->dbExec("UPDATE `$ground` SET id_pet=0 WHERE id_user=3");
        $this->dbExec("UPDATE `$ground` SET id_pet=? WHERE id=?", [$id,$slot]);
        $this->dbExec("UPDATE `$catalog` SET cena=1 WHERE id=?",[$id]);
        $page=$this->get('?'.$route.'&moderate', false);
        if ($route === 'mypetfarm') self::assertStringContainsString('Продажа всех сейчас недоступна', $page['body']);
        else self::assertMatchesRegularExpression("~sell_all_t[^>]*>[^<]+</a> за .*?<span class='title'>0</span>~s",$page['body']);
        $this->get($this->saleLink($route,$action), false);
        self::assertSame(1000,(int)$this->user('t_mid')['money']);
        self::assertSame($route === 'mypetfarm' ? $id : 0,(int)$this->dbValue("SELECT id_pet FROM `$ground` WHERE id=?",[$slot]));
    }
}
