<?php
final class VineyardOnceTest extends HttpTestCase
{
    private int $id;
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>99,'rubies'=>100000,'euro'=>10000,'money'=>1000,'rating'=>100,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->dbExec('DELETE FROM kolhoz_vin WHERE id_user=3');
        $this->dbExec('INSERT INTO kolhoz_vin (id_user,product,acceleration,start_time,end_time,results) VALUES (3,0,0,0,0,0)');
        $this->id=(int)self::db()->insert_id;
        $this->loginAs('t_mid');
    }
    private function action(string $key,bool $id=true): string
    {
        $page=$this->get('?vin',false)['body'];
        $prefix='?vin&'.$key.($id?'='.$this->id:'');
        preg_match('~href="('.preg_quote($prefix,'~').'&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$page,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }
    public function testNormalProductionCycleAndPurchase(): void
    {
        self::assertSame(200,$this->get($this->action('product'),false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT product FROM kolhoz_vin WHERE id=?',[$this->id]));
        self::assertSame(80000,(int)$this->user('t_mid')['rubies']);
        $this->dbExec('UPDATE kolhoz_vin SET start_time=?,end_time=? WHERE id=?',[time()-600,time()+3600,$this->id]);
        self::assertSame(200,$this->get($this->action('acceleration'),false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT acceleration FROM kolhoz_vin WHERE id=?',[$this->id]));
        self::assertSame(9980,(int)$this->user('t_mid')['euro']);
        self::assertSame(200,$this->get($this->action('extraction'),false)['code']);
        self::assertSame(0,(int)$this->dbValue('SELECT product FROM kolhoz_vin WHERE id=?',[$this->id]));
        self::assertSame(1,(int)$this->dbValue('SELECT results FROM kolhoz_vin WHERE id=?',[$this->id]));
        self::assertSame(200,$this->get($this->action('new_loza',false),false)['code']);
        self::assertSame(2,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_vin WHERE id_user=3'));
    }
    public function testSqlFailureAllowsRetry(): void
    {
        $path=$this->action('product');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_vin_failure BEFORE UPDATE ON kolhoz_vin FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(100000,(int)$this->user('t_mid')['rubies']);
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_vin_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT product FROM kolhoz_vin WHERE id=?',[$this->id]));
    }
}
