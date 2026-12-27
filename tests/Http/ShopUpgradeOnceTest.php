<?php
final class ShopUpgradeOnceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>99,'cultivator'=>0,'rubies'=>1000,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_mid');
    }
    private function action(): string
    {
        $page=$this->get('?shop=cultivator&level',false)['body'];
        preg_match("~href=['\"](\\?shop=cultivator&level&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }
    public function testNormalConsecutiveUpgrades(): void
    {
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame(1,(int)$this->user('t_mid')['cultivator']);
        self::assertSame(950,(int)$this->user('t_mid')['rubies']);
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame(2,(int)$this->user('t_mid')['cultivator']);
    }
    public function testFailureAllowsRetry(): void
    {
        $path=$this->action();
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_shop_upgrade_failure BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.cultivator<>OLD.cultivator THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(1000,(int)$this->user('t_mid')['rubies']);
            self::assertSame(0,(int)$this->user('t_mid')['cultivator']);
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_shop_upgrade_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->user('t_mid')['cultivator']);
    }
}
