<?php
final class FarmIncomeOnceTest extends HttpTestCase
{
    private function prepare(string $domain): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>99,'conveyor'=>1,'conveyor2'=>1,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $table=$domain==='pet' ? 'kolhoz_petground' : 'kolhoz_treeground';
        self::db()->query("UPDATE `$table` SET id_pet=1, time_money2=14400 WHERE id_user=3");
        $this->loginAs('t_mid');
    }
    private function action(string $domain, bool $bulk): string
    {
        $route=$domain==='pet'?'mypetfarm':'mytreefarm';
        $page=$this->get('?'.$route,false)['body'];
        $key=$bulk?'money_all':'money=[0-9]+';
        preg_match("~href=['\"](\\?".$route."&$key&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }
    public function testNormalSingleAndBulkIncome(): void
    {
        foreach (['pet','tree'] as $domain) {
            $this->prepare($domain);
            $before=(float)$this->user('t_mid')['money'];
            self::assertSame(200,$this->get($this->action($domain,false),false)['code']);
            $after=(float)$this->user('t_mid')['money'];
            self::assertGreaterThan($before,$after);
            self::assertSame(200,$this->get($this->action($domain,true),false)['code']);
            self::assertGreaterThan($after,(float)$this->user('t_mid')['money']);
        }
    }
    public function testIncomeFailureAllowsRetry(): void
    {
        foreach (['pet','tree'] as $domain) {
            $this->prepare($domain); $table=$domain==='pet'?'kolhoz_petground':'kolhoz_treeground';
            $path=$this->action($domain,true); $before=$this->user('t_mid')['money'];
            self::assertTrue(self::db()->query("CREATE TRIGGER eco06_income_failure BEFORE UPDATE ON `$table` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
            try {
                self::assertSame(500,$this->get($path,false)['code']);
                self::assertSame($before,$this->user('t_mid')['money']);
            } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_income_failure'); }
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertGreaterThan((float)$before,(float)$this->user('t_mid')['money']);
        }
    }
}
