<?php
final class CatalogLevelCacheTest extends HttpTestCase
{
    protected function setUp(): void
    {
        if (!getenv('CATALOG_CACHE_DIR') || !getenv('CATALOG_INSTALLATION')) self::markTestSkipped('Requires isolated shared cache.');
        self::resetDb();
        $this->dbExec("UPDATE kolhoz_user SET status='3',dostup='1',gardener='0' WHERE id=3");
        $this->loginAs('t_mid');
        $this->extraHeaders=['Referer: '.TEST_BASE.'/?admin'];
    }
    public function testAdminAddEditDeleteUpdatesList(): void
    {
        $this->get('?admin=levels');
        $this->post('?admin=levels&add',['ok'=>'Добавить','level'=>9001,'rating'=>100,'rubies'=>2],false);
        $id=(int)$this->dbValue("SELECT id FROM kolhoz_level WHERE level='9001'"); self::assertGreaterThan(0,$id);
        self::assertStringContainsString('9001 уровень',$this->get('?admin=levels')['body']);
        $this->post('?admin=levels&edit='.$id,['ok'=>'Сохранить','level'=>9001,'rating'=>250,'rubies'=>7],false);
        self::assertSame('250',(string)$this->dbValue('SELECT rating FROM kolhoz_level WHERE id=?',[$id]));
        self::assertStringContainsString('>7</span>',$this->get('?admin=levels')['body']);
        if (getenv('RUN_CATALOG_QUERY_TEST')==='1') {
            $queries=(new QueryCounter())->capture(fn() => $this->get('?admin=levels'));
            self::assertCount(0,array_filter($queries,static fn(string $sql): bool => (bool)preg_match('/(?:COUNT\\s*\\(\\s*\\*\\s*\\)|ORDER\\s+BY\\s+`?id`?\\s+DESC).*kolhoz_level|kolhoz_level.*ORDER\\s+BY\\s+`?id`?\\s+DESC/i',$sql)));
        }
        $this->get('?admin=levels&del='.$id.'&ok&t='.$this->csrfToken(),false);
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_level WHERE id=?',[$id]));
        self::assertStringNotContainsString('9001 уровень',$this->get('?admin=levels')['body']);
    }
    public function testLevelUpStillReadsLiveThreshold(): void
    {
        $this->get('?admin=levels'); // Сохраняем исходный порог в кэше отображения.
        $this->dbExec("UPDATE kolhoz_user SET level=1,rating='51' WHERE id=3");
        $this->dbExec("UPDATE kolhoz_level SET rating='50' WHERE level='2'");
        $this->get('?myfarm',false);
        self::assertSame('2',(string)$this->dbValue('SELECT level FROM kolhoz_user WHERE id=3'));
    }
}
