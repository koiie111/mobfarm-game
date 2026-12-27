<?php
final class CatalogFishCacheTest extends HttpTestCase
{
    protected function setUp(): void
    {
        if (!getenv('CATALOG_CACHE_DIR') || !getenv('CATALOG_INSTALLATION') || getenv('RUN_ISOLATED_FISH_UPLOAD')!=='1') self::markTestSkipped('Requires isolated cache and fish upload directory.');
        self::resetDb();
        self::db()->query('ALTER TABLE kolhoz_fish AUTO_INCREMENT = '.random_int(1000000,2000000000));
        $this->dbExec("UPDATE kolhoz_user SET status='3',dostup='1',sv='0',gardener='0' WHERE id=3");
        $this->dbExec("INSERT INTO kolhoz_ground_f (id,id_user,id_plant,cultivator,time) VALUES (9001,3,0,'1',0)");
        $this->loginAs('t_mid');
        $this->extraHeaders=['Referer: '.TEST_BASE.'/?admin'];
    }
    private function fields(): array { return ['ok'=>'Сохранить','name'=>'Тестовая рыба','cena'=>'111','rating'=>'10','money'=>'350','level'=>'1','count'=>'7','time'=>'600','time_soil'=>'120']; }
    private function pondLink(string $page, string $pattern): string
    {
        $body=$this->get($page,false)['body'];
        self::assertMatchesRegularExpression($pattern,$body);
        preg_match($pattern,$body,$match);
        return html_entity_decode($match[1],ENT_QUOTES | ENT_HTML5,'UTF-8');
    }
    private function uploadFish(array $fields): void
    {
        $path=tempnam(sys_get_temp_dir(),'fish-fixture-'); self::assertNotFalse($path);
        file_put_contents($path,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',true));
        try {
            $ch=curl_init(TEST_BASE.'/?admin=fish&add');
            $fields['t']=$this->csrfToken(); $fields['inc']=new CURLFile($path,'image/png','fixture.png');
            curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_COOKIEJAR=>$this->jar(),CURLOPT_COOKIEFILE=>$this->jar(),CURLOPT_HTTPHEADER=>['Referer: '.TEST_BASE.'/?admin'],CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$fields]);
            self::assertNotFalse(curl_exec($ch)); self::assertLessThan(500,(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE)); unset($ch);
        } finally { unlink($path); }
    }
    public function testExplicitCreateEditAndRealPond(): void
    {
        $form=$this->get('?admin=fish&add')['body'];
        foreach (['count','time','time_soil'] as $name) self::assertStringContainsString('name="'.$name.'"',$form);
        $this->uploadFish($this->fields());
        $id=(int)$this->dbValue("SELECT id FROM kolhoz_fish WHERE name='Тестовая рыба'"); self::assertGreaterThan(0,$id);
        self::assertSame(['7','600','120'],array_map('strval',array_values(self::db()->query('SELECT `count`,`time`,time_soil FROM kolhoz_fish WHERE id='.$id)->fetch_assoc())));
        $this->dbExec("INSERT INTO kolhoz_pond (id_user,id_plant,time) VALUES (4,?,?)",[$id,time()+3600]);
        self::assertStringContainsString('Тестовая рыба',$this->get('?uo=4')['body']);
        $this->get('?f_myfarm');
        $changed=$this->fields(); $changed['name']='Новая рыба'; $changed['count']='9'; $changed['time']='900'; $changed['time_soil']='300';
        $this->post('?admin=fish&edit='.$id,$changed,false);
        self::assertSame(['9','900','300'],array_map('strval',array_values(self::db()->query('SELECT `count`,`time`,time_soil FROM kolhoz_fish WHERE id='.$id)->fetch_assoc())));
        self::assertStringContainsString('Новая рыба',$this->get('?uo=4')['body']);
        if (getenv('RUN_CATALOG_QUERY_TEST')==='1') {
            foreach (['f_myfarm','uo=4'] as $route) {
                $queries=(new QueryCounter())->capture(fn() => $this->get('?'.$route));
                self::assertCount(0,array_filter($queries,static fn(string $sql): bool => (bool)preg_match('/\b(?:FROM|JOIN)\s+`?kolhoz_fish`?\b/i',$sql)));
            }
        }
        $this->dbExec('UPDATE kolhoz_fish SET cena=200 WHERE id=?',[$id]); // Намеренно оставляем устаревшее значение в кэше отображения.
        $this->dbExec('UPDATE kolhoz_user SET last_plant_f=? WHERE id=3',[$id]);
        $before=(int)$this->dbValue('SELECT money FROM kolhoz_user WHERE id=3');
        $seat=$this->pondLink('?f_myfarm',"~href=['\"](\\?f_myfarm&seat=9001&select=".$id."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~");
        $this->get($seat,false);
        $ground=self::db()->query('SELECT id_plant,`time`,time_soil FROM kolhoz_ground_f WHERE id=9001')->fetch_assoc();
        self::assertSame($id,(int)$ground['id_plant']); self::assertSame(600,(int)$ground['time']-(int)$ground['time_soil']);
        self::assertSame($before-200,(int)$this->dbValue('SELECT money FROM kolhoz_user WHERE id=3'));
        self::assertStringContainsString('Новая рыба',$this->get('?f_myfarm')['body']);
        $this->dbExec('UPDATE kolhoz_ground_f SET time_soil=? WHERE id=9001',[time()-1]);
        $soil=$this->pondLink('?f_myfarm&soil=9001',"~href=['\"](\\?f_myfarm&soil=9001&select=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~");
        $this->get($soil,false);
        self::assertSame('1',(string)$this->dbValue('SELECT soil FROM kolhoz_ground_f WHERE id=9001'));
        self::assertSame($before-250,(int)$this->dbValue('SELECT money FROM kolhoz_user WHERE id=3'));
        $this->dbExec('UPDATE kolhoz_ground_f SET `time`=? WHERE id=9001',[time()-1]);
        $harvest=$this->pondLink('?f_myfarm',"~href=['\"](\\?f_myfarm&harvest=9001&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~");
        $this->get($harvest,false);
        self::assertSame('9',(string)$this->dbValue("SELECT `count` FROM kolhoz_warehouse WHERE id_user=3 AND id_plant=? AND fish='1'",[$id]));
    }
    public function testRejectsUnsupportedAndOutOfRangeEditsWithoutMutation(): void
    {
        $before=(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_fish');
        $missing=$this->fields(); unset($missing['count']); $this->uploadFish($missing);
        self::assertSame($before,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_fish'));
        $row=self::db()->query('SELECT name,`count`,`time`,time_soil FROM kolhoz_fish WHERE id=1')->fetch_assoc();
        foreach ([['rost'=>'5'],['work'=>'x'],['count'=>'0'],['time'=>'abc'],['count'=>'2147483648']] as $bad) {
            $this->post('?admin=fish&edit=1',array_merge($this->fields(),$bad),false);
            self::assertSame($row,self::db()->query('SELECT name,`count`,`time`,time_soil FROM kolhoz_fish WHERE id=1')->fetch_assoc());
        }
    }
}
