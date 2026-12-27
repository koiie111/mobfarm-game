<?php
final class MessageRenderPerfTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->dbExec("INSERT INTO kolhoz_smiles (id,name,img) VALUES (9001,':q','ulibka.png'),(9002,':qmore','grust.png')");
        $this->dbExec("INSERT INTO kolhoz_chat (id,id_user,type,name,admod) VALUES (9001,3,'room','Комната','0')");
        foreach (range(1,10) as $i) $this->dbExec("INSERT INTO kolhoz_chat (id_user,mother,type,msg,time) VALUES (?,9001,'komm',':qmore',?)",[[1,2,4][$i%3],$i]);
        $this->dbExec("INSERT INTO kolhoz_forum (id,type,name,visit,locked,admod) VALUES (9001,'razdel','Раздел','','0','0')");
        $this->dbExec("INSERT INTO kolhoz_forum (id,type,name,mother,visit,time,time_obnov) VALUES (9002,'tema','Тема',9001,'',1,1)");
        foreach (range(1,10) as $i) $this->dbExec("INSERT INTO kolhoz_forum (id_user,mother,type,msg,time,otvet) VALUES (?,9002,'komm',':qmore',?,?)",[[1,2,4][$i%3],$i,$i%2===0 ? 3 : 0]);
        $this->dbExec('INSERT INTO kolhoz_forum_visit (id_forum,id_user) VALUES (9002,3)');
        foreach (range(1,10) as $i) $this->dbExec("INSERT INTO kolhoz_mail (id_user,id_kont,type,`read`,msg,time) VALUES (3,?,'to','1','Тест',?)",[[1,2,4][$i%3],$i]);
        $this->loginAs('t_mid');
    }
    public function testLongestSmileCodeWinsWithoutReplacingGeneratedMarkup(): void
    {
        $page=$this->get('?chat=9001');
        self::assertSame(10,substr_count($page['body'],'images/smiles/grust.png'));
        self::assertStringNotContainsString('images/smiles/ulibka.png',$page['body']);
    }
    public function testSmileCodesCannotCorruptProtectedBbcodeImages(): void
    {
        $this->dbExec("INSERT INTO kolhoz_smiles (id,name,img) VALUES (9003,'0,1,2,3,4,5,6,7,8,9,a,b,c,d,e,f','super.gif')");
        $this->dbExec("UPDATE kolhoz_chat SET msg='[img]https://outside.example/image.png[/img]' WHERE mother=9001 ORDER BY id LIMIT 1");
        $page=$this->get('?chat=9001');
        self::assertStringContainsString('src="https://outside.example/image.png"',$page['body']);
        self::assertStringNotContainsString('images/smiles/super.gifhttps://outside.example',$page['body']);
    }

    public function testDeletedAuthorIsRenderedWithoutExtraLookup(): void
    {
        $this->dbExec('UPDATE kolhoz_chat SET id_user=999999 WHERE mother=9001 ORDER BY id LIMIT 1');
        $page=$this->get('?chat=9001');
        self::assertStringContainsString('Удалённый игрок',$page['body']);
    }

    public function testDeletedReplyTargetDoesNotReusePreviousName(): void
    {
        $this->dbExec("UPDATE kolhoz_forum SET otvet=999999 WHERE mother=9002 AND time=3");
        $body = $this->get('?forum=9002')['body'];
        // Ровно пять чётных сообщений адресованы игроку.
        self::assertSame(5, substr_count($body, "t_mid</span>, "));
    }

    public function testForumBatchesAuthorsAndReplyTargets(): void
    {
        if (getenv('RUN_CATALOG_QUERY_TEST')!=='1') self::markTestSkipped('Requires isolated general_log privileges.');
        $page=$this->get('?forum=9002');
        self::assertSame(10,substr_count($page['body'],'images/smiles/grust.png'));
        $queries=(new QueryCounter())->capture(fn() => $this->get('?forum=9002'));
        $authors=array_filter($queries,static fn(string $sql): bool => (bool)preg_match('/FROM\s+`?kolhoz_user`?\s+WHERE\s+`?id`?\s*(?:=\s*[\'\"]?(?:1|2|4)[\'\"]?|IN\s*\()/i',$sql));
        self::assertCount(1,$authors,'One batch must load authors and reply targets.');
    }

    public function testMailboxBatchesCorrespondents(): void
    {
        if (getenv('RUN_CATALOG_QUERY_TEST')!=='1') self::markTestSkipped('Requires isolated general_log privileges.');
        $queries=(new QueryCounter())->capture(fn() => $this->get('?mail'));
        $authors=array_filter($queries,static fn(string $sql): bool => (bool)preg_match('/FROM\s+`?kolhoz_user`?\s+WHERE\s+`?id`?\s*(?:=\s*[\'\"]?(?:1|2|4)[\'\"]?|IN\s*\()/i',$sql));
        self::assertCount(1,$authors,'One batch must load mailbox correspondents.');
    }

    public function testAdminMailboxBatchesCorrespondentsWithoutChangingAccess(): void
    {
        if (getenv('RUN_CATALOG_QUERY_TEST')!=='1') self::markTestSkipped('Requires isolated general_log privileges.');
        $this->dbExec("UPDATE kolhoz_user SET status='3',dostup='1',public_mail=? WHERE id=3",[time()+3600]);
        $queries=(new QueryCounter())->capture(fn() => $this->get('?mail_al'));
        $authors=array_filter($queries,static fn(string $sql): bool => (bool)preg_match('/FROM\s+`?kolhoz_user`?\s+WHERE\s+`?id`?\s*(?:=\s*[\'\"]?(?:1|2|4)[\'\"]?|IN\s*\()/i',$sql));
        self::assertCount(1,$authors,'One batch must load admin mailbox correspondents.');
    }

    public function testTenMessagesUseAtMostOneAuthorQuery(): void
    {
        if (getenv('RUN_CATALOG_QUERY_TEST')!=='1') self::markTestSkipped('Requires isolated general_log privileges.');
        $this->get('?chat=9001');
        $queries=(new QueryCounter())->capture(fn() => $this->get('?chat=9001'));
        $authors=array_filter($queries,static fn(string $sql): bool => (bool)preg_match('/FROM\s+`?kolhoz_user`?\s+WHERE\s+`?id`?\s*(?:=\s*[\'\"]?(?:1|2|4)[\'\"]?|IN\s*\()/i',$sql));
        self::assertCount(1,$authors,'One batch query must load all message authors.');
        $expected = getenv('CATALOG_CACHE_DIR') && getenv('CATALOG_INSTALLATION') ? 0 : 1;
        self::assertCount($expected,array_filter($queries,static fn(string $sql): bool => (bool)preg_match('/FROM\s+`?kolhoz_smiles`?\b/i',$sql)));
    }
}
