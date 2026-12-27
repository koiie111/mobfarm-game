<?php

use PHPUnit\Framework\Attributes\DataProvider;

final class FarmMissingCatalogTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>99, 'sv'=>0, 'conveyor'=>1, 'conveyor2'=>1, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_mid');
    }

    public static function farms(): array
    {
        return [['mypetfarm','kolhoz_petground','животное'], ['mytreefarm','kolhoz_treeground','дерево']];
    }

    #[DataProvider('farms')]
    public function testUnknownObjectIsPreservedWithoutActions(string $route, string $table, string $label): void
    {
        $this->dbExec("UPDATE `$table` SET id_pet=0 WHERE id_user=3");
        $id=(int)$this->dbValue("SELECT MIN(id) FROM `$table` WHERE id_user=3");
        $this->dbExec("UPDATE `$table` SET id_pet=999999,time_money2=14400 WHERE id=?", [$id]);
        $before=self::db()->query("SELECT * FROM `$table` WHERE id=$id")->fetch_assoc();
        foreach (['', '&moderate'] as $query) {
            $response=$this->get('?'.$route.$query, false);
            self::assertSame(200, $response['code']);
            self::assertStringContainsString('Неизвестное '.$label, $response['body']);
            foreach (['buy','sell','level','money','food'] as $action) {
                self::assertStringNotContainsString('?'.$route.'&'.$action.'='.$id, $response['body']);
            }
            self::assertSame($before, self::db()->query("SELECT * FROM `$table` WHERE id=$id")->fetch_assoc());
        }
    }

    #[DataProvider('farms')]
    public function testBulkSalePreviewCountsOnlyKnownObjects(string $route, string $table, string $label): void
    {
        $catalog = $route === 'mypetfarm' ? 'kolhoz_pet' : 'kolhoz_tree';
        $item = self::db()->query("SELECT id,cena FROM `$catalog` WHERE cena > 0 ORDER BY id LIMIT 1")->fetch_assoc();
        self::assertNotNull($item);
        $this->dbExec("UPDATE `$table` SET id_pet=0 WHERE id_user=3");
        $ids = array_column(self::db()->query("SELECT id FROM `$table` WHERE id_user=3 ORDER BY id LIMIT 2")->fetch_all(MYSQLI_ASSOC), 'id');
        $this->dbExec("UPDATE `$table` SET id_pet=? WHERE id=?", [$item['id'], $ids[0]]);
        $this->dbExec("UPDATE `$table` SET id_pet=999999 WHERE id=?", [$ids[1]]);
        $response = $this->get('?'.$route.'&moderate', false);
        $amount = (string)($item['cena']/2);
        self::assertMatchesRegularExpression("~sell_all[^>]*>[^<]+</a> за .*?<span class='title'>".preg_quote($amount, '~')."</span>~s", $response['body']);
        self::assertSame('999999', (string)$this->dbValue("SELECT id_pet FROM `$table` WHERE id=?", [$ids[1]]));
    }
}
