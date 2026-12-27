<?php
final class CatalogPlantCacheTest extends HttpTestCase
{
    protected function setUp(): void
    {
        if (!getenv('CATALOG_CACHE_DIR') || !getenv('CATALOG_INSTALLATION')) self::markTestSkipped('Requires an isolated shared catalog cache.');
        self::resetDb();
        $this->dbExec("UPDATE kolhoz_user SET status='3',dostup='1',sv='0',last_plant=5 WHERE id=3");
        $this->dbExec("UPDATE kolhoz_plant SET name='Старая культура' WHERE id=5");
        $this->dbExec("UPDATE kolhoz_ground SET id_plant=5,cultivator=1,time=? WHERE id_user=3",[time()+3600]);
        $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,time) VALUES (4,5,'1',?)",[time()+3600]);
        $this->dbExec("INSERT INTO kolhoz_collective_gos (id,id_plant,type,active,time) VALUES (9001,5,'rating','0',1)");
        $this->dbExec('INSERT INTO kolhoz_collective_comp (id,id_gos,time) VALUES (9001,9001,1)');
        $this->loginAs('t_mid');
    }
    public function testWarmFarmAvoidsPerPlotCatalogQueries(): void
    {
        if (getenv('RUN_CATALOG_QUERY_TEST')!=='1') self::markTestSkipped('Requires isolated MySQL general_log privileges.');
        $this->get('?myfarm');
        $queries=(new QueryCounter())->capture(fn() => $this->get('?myfarm'));
        $plantQueries=array_filter($queries,static fn(string $sql): bool => (bool)preg_match('/\b(?:FROM|JOIN)\s+`?kolhoz_plant`?\b/i',$sql));
        self::assertCount(0,$plantQueries,'Warm display should not query plant for each plot.');
    }

    public function testAdminEditInvalidatesRealFarmDisplay(): void
    {
        $first=$this->get('?myfarm');
        self::assertStringContainsString('Старая культура',$first['body']);
        self::assertStringContainsString('Старая культура',$this->get('?uf=4')['body']);
        foreach (['?goshistory','?comphistory'] as $path) self::assertStringContainsString('Старая культура',$this->get($path)['body']);
        // Общая версия обязательна для обоих backend, JSON создаёт только файловый.
        self::assertNotEmpty(glob(getenv('CATALOG_CACHE_DIR').'/catalog-*.version') ?: []);
        $old=$this->dbValue('SELECT cena FROM kolhoz_plant WHERE id=5');
        $this->extraHeaders=['Referer: '.TEST_BASE.'/?admin=plants'];
        $this->post('?admin=plants&edit=5',['ok'=>'Сохранить','name'=>'Новая культура','cena'=>$old,'count'=>1,'time'=>1,'rating'=>1,'time_soil'=>1,'money'=>1,'level'=>1],false);
        self::assertSame('Новая культура',$this->dbValue('SELECT name FROM kolhoz_plant WHERE id=5'));
        self::assertSame((string)$old,(string)$this->dbValue('SELECT cena FROM kolhoz_plant WHERE id=5'));
        $after=$this->get('?myfarm');
        self::assertStringContainsString('Новая культура',$after['body']);
        self::assertStringContainsString('Новая культура',$this->get('?uf=4')['body']);
        foreach (['?goshistory','?comphistory'] as $path) self::assertStringContainsString('Новая культура',$this->get($path)['body']);
        self::assertStringNotContainsString('Старая культура',$after['body']);
        self::resetDb();
        $this->dbExec("UPDATE kolhoz_plant SET name='После сброса' WHERE id=5");
        $this->dbExec("UPDATE kolhoz_ground SET id_plant=5,cultivator='1',time=? WHERE id_user=3",[time()+3600]);
        $afterReset=$this->get('?myfarm');
        self::assertStringContainsString('После сброса',$afterReset['body']);
        self::assertStringNotContainsString('Новая культура',$afterReset['body']);
    }
}
