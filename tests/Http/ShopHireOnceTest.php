<?php
final class ShopHireOnceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>99,'rubies'=>1000,'gardener'=>0,'garden_time'=>0,'trofim'=>0,'trofim_time'=>0,'workman'=>0,'workman_time'=>0]);
        $this->loginAs('t_mid');
    }
    private function action(string $role,string $flag): string
    {
        $page=$this->decodedLinks($this->get('?shop='.$role.'&sell=1&tim=1',false)['body']);
        preg_match("~href=['\"](\\?shop=".$role."&sell=1&tim=1&".$flag."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }
    public function testNormalHiringEachWorker(): void
    {
        foreach (['workman'=>'workmaner','trofim'=>'trofimok','gardener'=>'guardok'] as $role=>$flag) {
            self::assertSame(200,$this->get($this->action($role,$flag),false)['code']);
            self::assertSame(1,(int)$this->user('t_mid')[$role]);
        }
        self::assertSame(969,(int)$this->user('t_mid')['rubies']);
    }
    public function testFailureAllowsRetry(): void
    {
        $path=$this->action('gardener','guardok');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_shop_hire_failure BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.gardener<>OLD.gardener THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(1000,(int)$this->user('t_mid')['rubies']);
            self::assertSame(0,(int)$this->user('t_mid')['gardener']);
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_shop_hire_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->user('t_mid')['gardener']);
    }
}
