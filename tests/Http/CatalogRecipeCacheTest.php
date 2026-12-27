<?php
final class CatalogRecipeCacheTest extends HttpTestCase
{
    private int $marketId;
    protected function setUp(): void
    {
        if (!getenv('CATALOG_CACHE_DIR') || !getenv('CATALOG_INSTALLATION')) self::markTestSkipped('Requires isolated shared cache.');
        self::resetDb();
        $this->dbExec("UPDATE kolhoz_user SET status='3',dostup='1',sv='0',gardener='0',last_plant2=9001,double_res=0 WHERE id=3");
        $this->dbExec("INSERT INTO kolhoz_plant2 (id,name,cena,`count`,time,rating,rubies,level) VALUES (9001,'Старый рецепт',100,2,3600,10,20,1)");
        $this->dbExec("INSERT INTO kolhoz_market (id_user,id_plant2,`count`,arena) VALUES (3,9001,10,'0')");
        $this->marketId=(int)self::db()->insert_id;
        $this->dbExec("INSERT INTO kolhoz_polka2 (id_user,id_plant2,cultivator2,time) VALUES (3,9001,'1',?)",[time()+3600]);
        $this->loginAs('t_mid');
        $this->extraHeaders=['Referer: '.TEST_BASE.'/?admin'];
    }
    public function testAdminEditUpdatesMarketAndCellar(): void
    {
        $market=$this->get('?market');
        self::assertStringContainsString('Старый рецепт',$market['body']);
        self::assertStringContainsString('<span>100</span>',$market['body']);
        self::assertStringContainsString('Старый рецепт',$this->get('?mycellar')['body']);
        $this->post('?admin=recipes&edit=9001',['ok'=>'Сохранить','name'=>'Новый рецепт','cena'=>100,'count'=>2,'time'=>60,'rating'=>10,'ruby'=>40,'level'=>1],false);
        self::assertSame('40',(string)$this->dbValue('SELECT rubies FROM kolhoz_plant2 WHERE id=9001'));
        $market=$this->get('?market');
        self::assertStringContainsString('Новый рецепт',$market['body']);
        self::assertStringContainsString('<span>200</span>',$market['body']);
        self::assertStringContainsString('Новый рецепт',$this->get('?mycellar')['body']);
        if (getenv('RUN_CATALOG_QUERY_TEST')==='1') {
            foreach (['market','mycellar'] as $route) {
                $queries=(new QueryCounter())->capture(fn() => $this->get('?'.$route));
                self::assertCount(0,array_filter($queries,static fn(string $sql): bool => (bool)preg_match('/\\b(?:FROM|JOIN)\\s+`?kolhoz_plant2`?\\b/i',$sql)));
            }
        }
    }
    public function testSaleReadsLiveRecipeWhileDisplayCacheIsOlder(): void
    {
        $page=$this->get('?market')['body'];
        preg_match("~href=['\"](\\?market&sell_all&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$link);
        self::assertNotEmpty($link);
        $this->dbExec('UPDATE kolhoz_plant2 SET rubies=40 WHERE id=9001');
        $before=(int)$this->dbValue('SELECT rubies FROM kolhoz_user WHERE id=3');
        $this->get($link[1],false);
        self::assertSame($before+200,(int)$this->dbValue('SELECT rubies FROM kolhoz_user WHERE id=3'));
    }
}
