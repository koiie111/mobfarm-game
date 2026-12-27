<?php
require_once __DIR__ . '/HttpTestCase.php';

final class CollectiveFlowerbedQuotaTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['gardener'=>0,'garden_time'=>0]);
        $this->loginAs('t_mid');
    }

    public function testTooShortExchangeIntervalIsRejected(): void
    {
        $this->dbExec("UPDATE kolhoz_collective SET flowerbed='1',level=8641,money=1000000,rubies=100 WHERE id=1");
        $sql='SELECT money,rubies,time_obmen FROM kolhoz_collective WHERE id=1';
        $before=self::db()->query($sql)->fetch_assoc();
        self::assertSame(409, $this->get('?collective=1&flowerbed', false)['code']);
        self::assertSame($before, self::db()->query($sql)->fetch_assoc());
    }

    public function testCraftedFiftyCannotSpendThreeAccruedRubies(): void
    {
        $old=time()-3*864-30;
        $this->dbExec("UPDATE kolhoz_collective SET flowerbed='1',level=10,time_obmen=?,money=1000000,rubies=100 WHERE id=1",[$old]);
        $page=$this->get('?collective=1&flowerbed')['body'];
        self::assertSame(1,preg_match('/flowerbed&convert=1&t=[a-f0-9]{64}&once=([a-f0-9]{64})/',$page,$match));
        $token=$match[1]; $before=self::db()->query('SELECT money,rubies,time_obmen FROM kolhoz_collective WHERE id=1')->fetch_assoc();
        $path='?collective=1&flowerbed&convert=50&once='.$token.'&t='.$this->csrfToken();
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame($before,self::db()->query('SELECT money,rubies,time_obmen FROM kolhoz_collective WHERE id=1')->fetch_assoc());
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$token)]));
        $valid='?collective=1&flowerbed&convert=1&once='.$token.'&t='.$this->csrfToken();
        self::assertSame(200,$this->get($valid,false)['code']);
        self::assertSame('990000',test_amount($this->dbValue('SELECT money FROM kolhoz_collective WHERE id=1')));
        self::assertSame('101',test_amount($this->dbValue('SELECT rubies FROM kolhoz_collective WHERE id=1')));
        self::assertSame($old+864,(int)$this->dbValue('SELECT time_obmen FROM kolhoz_collective WHERE id=1'));
    }
}
