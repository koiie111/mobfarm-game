<?php
final class CatalogGiftCacheTest extends HttpTestCase
{
    protected function setUp(): void
    {
        if (!getenv('CATALOG_CACHE_DIR') || !getenv('CATALOG_INSTALLATION')) self::markTestSkipped('Requires isolated shared cache.');
        self::resetDb();
        $this->dbExec("UPDATE kolhoz_user SET status='3',dostup='1',gardener='0' WHERE id=3");
        $this->dbExec("INSERT INTO kolhoz_gift_cat (id,name) VALUES (9001,'Тестовая категория')");
        $this->dbExec("INSERT INTO kolhoz_gift (id,name,cena,id_cat) VALUES (9001,'Старый подарок',100,9001)");
        $this->dbExec("INSERT INTO kolhoz_gifts (id_user,id_kont,id_gift,time,`read`,msg) VALUES (3,4,9001,1,'1','Тест')");
        $this->loginAs('t_mid');
        $this->extraHeaders=['Referer: '.TEST_BASE.'/?admin'];
    }
    public function testAdminEditUpdatesReceivedGiftAndWarmPageAvoidsCatalogQueries(): void
    {
        self::assertStringContainsString('Старый подарок',$this->get('?presents=3')['body']);
        $this->post('?admin=gifts&cat=9001&edit=9001',['ok'=>'Сохранить','name'=>'Новый подарок','cena'=>200],false);
        self::assertSame('200',(string)$this->dbValue('SELECT cena FROM kolhoz_gift WHERE id=9001'));
        $page=$this->get('?presents=3');
        self::assertStringContainsString('Новый подарок',$page['body']);
        self::assertStringNotContainsString('Старый подарок',$page['body']);
        if (getenv('RUN_CATALOG_QUERY_TEST')==='1') {
            $queries=(new QueryCounter())->capture(fn() => $this->get('?presents=3'));
            self::assertCount(0,array_filter($queries,static fn(string $sql): bool => (bool)preg_match('/\\b(?:FROM|JOIN)\\s+`?kolhoz_gift`?\\b/i',$sql)));
        }
    }
    public function testAdminAddInvalidatesGiftCatalog(): void
    {
        if (getenv('RUN_ISOLATED_GIFT_UPLOAD')!=='1') self::markTestSkipped('Requires an isolated gift image directory.');
        self::db()->query('ALTER TABLE kolhoz_gift AUTO_INCREMENT = '.random_int(1000000,2000000000));
        $this->get('?presents=3');
        $file=tempnam(sys_get_temp_dir(),'gift-fixture-'); self::assertNotFalse($file);
        file_put_contents($file,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',true));
        try {
            $ch=curl_init(TEST_BASE.'/?admin=gifts&cat=9001&add');
            curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_COOKIEJAR=>$this->jar(),CURLOPT_COOKIEFILE=>$this->jar(),CURLOPT_HTTPHEADER=>['Referer: '.TEST_BASE.'/?admin'],CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>['ok'=>'Добавить','name'=>'Добавленный подарок','cena'=>'300','t'=>$this->csrfToken(),'file'=>new CURLFile($file,'image/png','fixture.png')]]);
            self::assertNotFalse(curl_exec($ch)); self::assertLessThan(500,(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE)); unset($ch);
        } finally { unlink($file); }
        $id=(int)$this->dbValue("SELECT id FROM kolhoz_gift WHERE name='Добавленный подарок'"); self::assertGreaterThan(0,$id);
        $this->dbExec("INSERT INTO kolhoz_gifts (id_user,id_kont,id_gift,time,`read`,msg) VALUES (3,4,?,2,'1','Тест')",[$id]);
        self::assertStringContainsString('Добавленный подарок',$this->get('?presents=3')['body']);
    }
    public function testCategoryDeletionInvalidatesAllItsGiftRows(): void
    {
        if (getenv('RUN_ISOLATED_GIFT_UPLOAD')!=='1') self::markTestSkipped('Requires an isolated gift image directory.');
        $this->get('?presents=3');
        $this->get('?admin=gifts&del=9001&ok&t='.$this->csrfToken(),false);
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_gift WHERE id_cat=9001'));
        self::assertNotFalse(db_connect(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME));
        self::assertArrayNotHasKey(9001,catalog_display_rows('gift'));
    }
    public function testSendingGiftReadsFreshPriceWhenDisplayCacheIsOld(): void
    {
        $this->get('?presents=3');
        $form=$this->get('?presents=4&do&cat=9001&gift=9001')['body'];
        preg_match("~name=['\"]once['\"] value=['\"]([a-f0-9]{64})['\"]~",$form,$token);
        self::assertNotEmpty($token);
        $this->dbExec('UPDATE kolhoz_gift SET cena=250 WHERE id=9001');
        $before=(int)$this->dbValue('SELECT money FROM kolhoz_user WHERE id=3');
        $this->post('?presents=4&do&cat=9001&gift=9001&ok',['msg'=>'Тест','once'=>$token[1]],false);
        self::assertSame($before-250,(int)$this->dbValue('SELECT money FROM kolhoz_user WHERE id=3'));
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_gifts WHERE id_user=4 AND id_kont=3 AND id_gift=9001'));
    }
}
