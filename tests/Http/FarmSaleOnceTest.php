<?php
final class FarmSaleOnceTest extends HttpTestCase
{
    private function prepare(string $kind): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>99,'money'=>10000,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $table=$kind==='pet'?'kolhoz_petground':'kolhoz_treeground';
        self::db()->query("UPDATE `$table` SET id_pet=1 WHERE id_user=3");
        $this->loginAs('t_mid');
    }
    private function action(string $kind,bool $all): string
    {
        $route=$kind==='pet'?'mypetfarm':'mytreefarm';
        $key=$all?($kind==='pet'?'sell_all':'sell_all_t'):'sell=1';
        $page=html_entity_decode($this->get('?'.$route.'&'.$key,false)['body'],ENT_QUOTES | ENT_HTML5,'UTF-8');
        preg_match("~href=['\"](\\?".$route.'&'.preg_quote($key,'~')."&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }
    public function testNormalSingleAndBulkSales(): void
    {
        foreach (['pet','tree'] as $kind) {
            $this->prepare($kind); $table=$kind==='pet'?'kolhoz_petground':'kolhoz_treeground';
            $before=(float)$this->user('t_mid')['money'];
            self::assertSame(200,$this->get($this->action($kind,false),false)['code']);
            self::assertSame(0,(int)$this->dbValue("SELECT id_pet FROM `$table` WHERE id=1"));
            self::assertGreaterThan($before,(float)$this->user('t_mid')['money']);
            self::assertSame(200,$this->get($this->action($kind,true),false)['code']);
            self::assertSame(0,(int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE id_user=3 AND id_pet<>0"));
        }
    }
    public function testFailureAllowsRetry(): void
    {
        foreach (['pet','tree'] as $kind) {
            $this->prepare($kind); $table=$kind==='pet'?'kolhoz_petground':'kolhoz_treeground';
            $path=$this->action($kind,true);
            self::assertTrue(self::db()->query("CREATE TRIGGER eco06_farm_sale_failure BEFORE UPDATE ON `$table` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
            try {
                self::assertSame(500,$this->get($path,false)['code']);
                self::assertSame(10000,(int)$this->user('t_mid')['money']);
            } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_farm_sale_failure'); }
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame(0,(int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE id_user=3 AND id_pet<>0"));
        }
    }
}
