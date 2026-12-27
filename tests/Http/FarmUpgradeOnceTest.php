<?php
final class FarmUpgradeOnceTest extends HttpTestCase
{
    private function prepare(string $domain): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>99,'money'=>1000000,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $table=$domain==='pet'?'kolhoz_petground':'kolhoz_treeground';
        self::db()->query("UPDATE `$table` SET id_pet=1, level=1 WHERE id=1 AND id_user=3");
        $this->loginAs('t_mid');
    }
    private function action(string $domain,bool $all): string
    {
        $route=$domain==='pet'?'mypetfarm':'mytreefarm'; $key=$all?'level_all':'level';
        $page=$this->get('?'.$route.'&moderate',false)['body'];
        preg_match("~href=['\"](\\?".$route."&$key=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }
    public function testNormalUpgrades(): void
    {
        foreach (['pet','tree'] as $domain) {
            $this->prepare($domain); $table=$domain==='pet'?'kolhoz_petground':'kolhoz_treeground';
            self::assertSame(200,$this->get($this->action($domain,false),false)['code']);
            self::assertSame(2,(int)$this->dbValue("SELECT level FROM `$table` WHERE id=1"));
            self::assertSame(998000,(int)$this->user('t_mid')['money']);
            self::assertSame(200,$this->get($this->action($domain,true),false)['code']);
            self::assertSame(20,(int)$this->dbValue("SELECT level FROM `$table` WHERE id=1"));
            self::assertSame(791000,(int)$this->user('t_mid')['money']);
        }
    }
    public function testFailureAllowsRetry(): void
    {
        foreach (['pet','tree'] as $domain) {
            $this->prepare($domain); $table=$domain==='pet'?'kolhoz_petground':'kolhoz_treeground';
            $path=$this->action($domain,false);
            self::assertTrue(self::db()->query("CREATE TRIGGER eco06_upgrade_failure BEFORE UPDATE ON `$table` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
            try {
                self::assertSame(500,$this->get($path,false)['code']);
                self::assertSame(1000000,(int)$this->user('t_mid')['money']);
                self::assertSame(1,(int)$this->dbValue("SELECT level FROM `$table` WHERE id=1"));
            } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_upgrade_failure'); }
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame(2,(int)$this->dbValue("SELECT level FROM `$table` WHERE id=1"));
        }
    }
}
