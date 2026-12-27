<?php
use PHPUnit\Framework\Attributes\DataProvider;
final class ElysiumProductionOnceTest extends HttpTestCase
{
    public static function planets(): array { return [['one','kolhoz_loc_money'],['two','kolhoz_loc_rubies']]; }
    private int $id;
    private function prepare(string $table): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>99,'elysium_open'=>1,'money'=>'1000000000000000000000','rubies'=>'1000000000000000000','euro'=>1000,'rating'=>100,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->dbExec("DELETE FROM `$table` WHERE id_user=3");
        $this->dbExec("INSERT INTO `$table` (id_user,product,acceleration,start_time,end_time,results) VALUES (3,0,0,0,0,0)");
        $this->id=(int)self::db()->insert_id;
        $this->loginAs('t_mid');
    }
    private function action(string $planet,string $key,bool $id=true): string
    {
        $route='?elysium&location_'.$planet; $page=$this->get($route,false)['body'];
        $prefix=$route.'&'.$key.($id?'='.$this->id:'');
        preg_match('~href="('.preg_quote($prefix,'~').'&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$page,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }
    #[DataProvider('planets')]
    public function testNormalCycleAndPurchase(string $planet,string $table): void
    {
        $this->prepare($table);
        self::assertSame(200,$this->get($this->action($planet,'product'),false)['code']);
        self::assertSame(1,(int)$this->dbValue("SELECT product FROM `$table` WHERE id=?",[$this->id]));
        self::assertSame('999999999980000000',test_amount($this->user('t_mid')['rubies']));
        $this->dbExec("UPDATE `$table` SET start_time=?,end_time=? WHERE id=?",[time()-600,time()+3600,$this->id]);
        self::assertSame(200,$this->get($this->action($planet,'acceleration'),false)['code']);
        self::assertSame(1,(int)$this->dbValue("SELECT acceleration FROM `$table` WHERE id=?",[$this->id]));
        self::assertSame(980,(int)$this->user('t_mid')['euro']);
        self::assertSame(200,$this->get($this->action($planet,'extraction'),false)['code']);
        self::assertSame(0,(int)$this->dbValue("SELECT product FROM `$table` WHERE id=?",[$this->id]));
        self::assertSame(1,(int)$this->dbValue("SELECT results FROM `$table` WHERE id=?",[$this->id]));
        self::assertSame(200,$this->get($this->action($planet,'new_spaceship',false),false)['code']);
        self::assertSame(2,(int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE id_user=3"));
        $user=$this->user('t_mid');
        self::assertSame($planet==='one' ? '980300000000000000000' : '980299999980000000',test_amount($user[$planet==='one' ? 'money' : 'rubies']));
    }
    #[DataProvider('planets')]
    public function testFailureAllowsRetry(string $planet,string $table): void
    {
        $this->prepare($table); $path=$this->action($planet,'product');
        $before=(string)$this->user('t_mid')['rubies'];
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_planet_failure BEFORE UPDATE ON `$table` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame($before,(string)$this->user('t_mid')['rubies']);
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_planet_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue("SELECT product FROM `$table` WHERE id=?",[$this->id]));
    }
}
