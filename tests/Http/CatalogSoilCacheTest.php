<?php
final class CatalogSoilCacheTest extends HttpTestCase
{
    protected function setUp(): void
    {
        if (!getenv('CATALOG_CACHE_DIR') || !getenv('CATALOG_INSTALLATION')) self::markTestSkipped('Requires isolated shared cache.');
        self::resetDb();
        $this->dbExec("UPDATE kolhoz_user SET status='3',dostup='1',sv='0',gardener='0',last_soil=9001 WHERE id=3");
        $this->dbExec("INSERT INTO kolhoz_soil (id,name,cena,time,rating,level) VALUES (9001,'Старое удобрение',100,3600,10,1)");
        $this->dbExec("UPDATE kolhoz_ground SET id_plant=5,cultivator='1',soil='0',time_soil=0,time=? WHERE id_user=3",[time()+3600]);
        $this->loginAs('t_mid');
        $this->extraHeaders=['Referer: '.TEST_BASE.'/?admin'];
    }
    public function testEditInvalidatesDisplayedSoilAndWarmFarmDoesNotQueryIt(): void
    {
        self::assertStringContainsString('Старое удобрение',$this->get('?myfarm')['body']);
        $this->post('?admin=soils&edit=9001',['ok'=>'Сохранить','name'=>'Новое удобрение','cena'=>100,'time'=>60,'rating'=>10,'level'=>1],false);
        self::assertSame('Новое удобрение',$this->dbValue('SELECT name FROM kolhoz_soil WHERE id=9001'));
        $page=$this->get('?myfarm');
        self::assertStringContainsString('Новое удобрение',$page['body']);
        self::assertStringNotContainsString('Старое удобрение',$page['body']);
        if (getenv('RUN_CATALOG_QUERY_TEST')==='1') {
            $queries=(new QueryCounter())->capture(fn() => $this->get('?myfarm'));
            self::assertCount(0,array_filter($queries,static fn(string $sql): bool => (bool)preg_match('/\\b(?:FROM|JOIN)\\s+`?kolhoz_soil`?\\b/i',$sql)));
        }
    }
}
