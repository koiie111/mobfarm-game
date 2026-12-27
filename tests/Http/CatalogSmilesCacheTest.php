<?php
final class CatalogSmilesCacheTest extends HttpTestCase
{
    protected function setUp(): void
    {
        if (!getenv('CATALOG_CACHE_DIR') || !getenv('CATALOG_INSTALLATION') || getenv('RUN_ISOLATED_SMILE_UPLOAD')!=='1') self::markTestSkipped('Requires isolated shared cache.');
        self::resetDb();
        self::assertNotFalse(file_put_contents(__DIR__.'/../../images/smiles/synthetic.png',base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',true)));
        $this->dbExec("INSERT INTO kolhoz_smiles (id,name,img) VALUES (9001,':alpha:','synthetic.png')");
        $this->dbExec("INSERT INTO kolhoz_chat (id,id_user,type,name,admod) VALUES (9001,1,'room','Комната','0')");
        foreach (range(1,3) as $i) $this->dbExec("INSERT INTO kolhoz_chat (id_user,mother,type,msg,time) VALUES (1,9001,'komm',':alpha:',?)",[$i]);
        $this->loginAs('t_admin');
    }
    public function testRealEditsAdditionsAndDeletionInvalidateChat(): void
    {
        $page=$this->get('?chat=9001');
        self::assertGreaterThanOrEqual(3,substr_count($page['body'],"images/smiles/synthetic.png"));
        if (getenv('TEST_WEB_APCU') !== '1') {
            self::assertNotEmpty(glob(getenv('CATALOG_CACHE_DIR').'/catalog-*-smiles-*.json') ?: []);
        }
        if (getenv('RUN_CATALOG_QUERY_TEST')==='1') {
            $queries=(new QueryCounter())->capture(fn() => $this->get('?chat=9001'));
            self::assertCount(0,array_filter($queries,static fn(string $sql): bool => (bool)preg_match('/\\bFROM\\s+`?kolhoz_smiles`?\\b/i',$sql)));
        }
        $this->post('?smiles&edit=9001',['submited'=>'ok','name'=>':beta:'],false);
        self::assertSame(':beta:',$this->dbValue('SELECT name FROM kolhoz_smiles WHERE id=9001'));
        $this->dbExec("UPDATE kolhoz_chat SET msg=':beta:' WHERE mother=9001");
        self::assertGreaterThanOrEqual(3,substr_count($this->get('?chat=9001')['body'],'images/smiles/synthetic.png'));
        $this->uploadSmile();
        $id=(int)$this->dbValue("SELECT id FROM kolhoz_smiles WHERE name=':gamma:'");
        self::assertGreaterThan(0,$id);
        $img=(string)$this->dbValue('SELECT img FROM kolhoz_smiles WHERE id=?',[$id]);
        $this->dbExec("UPDATE kolhoz_chat SET msg=':gamma:' WHERE mother=9001");
        self::assertGreaterThanOrEqual(3,substr_count($this->get('?chat=9001')['body'],'images/smiles/'.$img));
        $this->get('?smiles&delete='.$id.'&t='.$this->csrfToken(),false);
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_smiles WHERE id=?',[$id]));
        self::assertFileDoesNotExist(__DIR__.'/../../images/smiles/'.$img);
        $after=$this->get('?chat=9001');
        self::assertStringNotContainsString('images/smiles/'.$img,$after['body']);
        self::assertStringContainsString(':gamma:',$after['body']);
    }
    private function uploadSmile(): void
    {
        $file=tempnam(sys_get_temp_dir(),'smile-fixture-');
        self::assertNotFalse($file);
        file_put_contents($file,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',true));
        try {
            $ch=curl_init(TEST_BASE.'/?smiles&add');
            curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_COOKIEJAR=>$this->jar(),CURLOPT_COOKIEFILE=>$this->jar(),CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>['submited'=>'ok','name'=>':gamma:','t'=>$this->csrfToken(),'file'=>new CURLFile($file,'image/png','fixture.png')]]);
            self::assertNotFalse(curl_exec($ch));
            self::assertLessThan(500,(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE));
            unset($ch);
        } finally { unlink($file); }
    }
}
