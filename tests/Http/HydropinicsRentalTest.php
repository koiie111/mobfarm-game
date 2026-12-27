<?php

final class HydropinicsRentalTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->dbExec('UPDATE kolhoz_user SET gardener=0,trofim=0,workman=0 WHERE id=3');
        $this->loginAs('t_mid');
    }

    private function confirmation(int $option): string
    {
        $page=$this->get('?shop=hydropinics&arend='.$option,false)['body'];
        preg_match("~href=['\"](\?shop=hydropinics&arend=".$option."&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m);
        return $m[1];
    }

    private function rent(int $type, int $expires, int $rubies, int $option=1): array
    {
        $this->dbExec('UPDATE kolhoz_user SET hydropinics_type=?,hydropinics_time=?,rubies=? WHERE id=3',[$type,$expires,$rubies]);
        $price=[1=>5,2=>10,3=>20,4=>30][$option];
        if ($rubies<$price) $this->dbExec('UPDATE kolhoz_user SET rubies=? WHERE id=3',[$price]);
        $confirmation=$this->confirmation($option);
        if ($rubies<$price) $this->dbExec('UPDATE kolhoz_user SET rubies=? WHERE id=3',[$rubies]);
        $this->get($confirmation,false);
        return self::db()->query('SELECT hydropinics_type,hydropinics_time,rubies FROM kolhoz_user WHERE id=3')->fetch_assoc();
    }

    public function testReplayDoesNotExtendAndFreshConfirmationCan(): void
    {
        $expires=time()+3600;
        $this->dbExec('UPDATE kolhoz_user SET hydropinics_type=500,hydropinics_time=?,rubies=100 WHERE id=3',[$expires]);
        $path=$this->confirmation(1);
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame($expires+18000,(int)$this->dbValue('SELECT hydropinics_time FROM kolhoz_user WHERE id=3'));
        self::assertSame(95,(int)$this->user('t_mid')['rubies']);
        self::assertSame(200,$this->get($this->confirmation(1),false)['code']);
        self::assertSame($expires+36000,(int)$this->dbValue('SELECT hydropinics_time FROM kolhoz_user WHERE id=3'));
        self::assertSame(90,(int)$this->user('t_mid')['rubies']);
    }

    public function testConfirmationCannotChangeOffer(): void
    {
        $this->dbExec('UPDATE kolhoz_user SET rubies=100 WHERE id=3');
        $path=$this->confirmation(1);
        $forged=str_replace('arend=1','arend=2',$path);
        self::assertSame(409,$this->get($forged,false)['code']);
        self::assertSame(100,(int)$this->user('t_mid')['rubies']);
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(95,(int)$this->user('t_mid')['rubies']);
    }

    public function testLotteryEffectSurvivesPaidExtension(): void
    {
        $expires=time()+3600;
        $after=$this->rent(500,$expires,100);
        $this->assertSame('500',(string)$after['hydropinics_type']);
        $this->assertSame($expires+18000,(int)$after['hydropinics_time']);
        $this->assertSame('95',test_amount($after['rubies']));
    }

    public function testOrdinaryEffectStillAddsAndCapsAtThreeHundred(): void
    {
        $expires=time()+3600;
        $this->assertSame('250',(string)$this->rent(200,$expires,100)['hydropinics_type']);
        $this->assertSame('300',(string)$this->rent(290,$expires,100)['hydropinics_type']);
    }

    public function testExpiredLotteryEffectDoesNotCarryForward(): void
    {
        $after=$this->rent(500,time()-1,100);
        $this->assertSame('50',(string)$after['hydropinics_type']);
        $this->assertSame('95',test_amount($after['rubies']));
    }

    public function testAllOffersRetainPriceStrengthAndDuration(): void
    {
        foreach ([1=>[5,5,50],2=>[10,10,100],3=>[20,20,200],4=>[30,30,300]] as $option=>[$price,$hours,$strength]) {
            $now=time();
            $after=$this->rent(0,0,100,$option);
            $this->assertSame((string)$strength,(string)$after['hydropinics_type']);
            $this->assertSame((string)(100-$price),test_amount($after['rubies']));
            $this->assertGreaterThanOrEqual($now+$hours*3600,(int)$after['hydropinics_time']);
            $this->assertLessThanOrEqual(time()+$hours*3600,(int)$after['hydropinics_time']);
        }
    }

    public function testInsufficientFundsDoNotChangeActivePrize(): void
    {
        $expires=time()+3600;
        $after=$this->rent(500,$expires,4);
        $this->assertSame('500',(string)$after['hydropinics_type']);
        $this->assertSame($expires,(int)$after['hydropinics_time']);
        $this->assertSame('4',test_amount($after['rubies']));
    }
    public function testOutOfRangeUpdateRollsBackPayment(): void
    {
        $expires=time()+3600;
        $this->dbExec('UPDATE kolhoz_user SET botanik=2147483647 WHERE id=3');
        $after=$this->rent(500,$expires,100);
        $this->assertSame('500',(string)$after['hydropinics_type']);
        $this->assertSame($expires,(int)$after['hydropinics_time']);
        $this->assertSame('100',test_amount($after['rubies']));
        $this->assertSame('2147483647',(string)self::db()->query('SELECT botanik FROM kolhoz_user WHERE id=3')->fetch_row()[0]);
    }

    public function testConcurrentSpendUsesCurrentBalance(): void
    {
        $expires=time()+3600;
        $this->dbExec('UPDATE kolhoz_user SET hydropinics_type=500,hydropinics_time=?,rubies=100 WHERE id=3',[$expires]);
        $confirmation=$this->confirmation(1);
        $db=self::db();
        $db->begin_transaction();
        $db->query('SELECT id FROM kolhoz_user WHERE id=3 FOR UPDATE');
        $ch=curl_init(TEST_BASE.'/'.$confirmation);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_COOKIEFILE=>$this->jar(), CURLOPT_TIMEOUT=>20]);
        $multi=curl_multi_init();
        curl_multi_add_handle($multi,$ch);
        try {
            $waiting=false;
            $deadline=microtime(true)+10;
            do {
                curl_multi_exec($multi,$running);
                $rows=$db->query('SHOW FULL PROCESSLIST');
                while ($row=$rows->fetch_assoc()) {
                    $sql=$row['Info'] ?? '';
                    if (str_contains($sql,'UPDATE `kolhoz_user`') || (str_contains($sql,'FROM `kolhoz_user`') && str_contains($sql,'FOR UPDATE'))) {
                        $waiting=true;
                        break;
                    }
                }
                if (!$waiting) usleep(50000);
            } while (!$waiting && $running && microtime(true)<$deadline);
            $this->assertTrue($waiting,'Запрос должен дождаться блокировки пользователя');
            $this->assertTrue($db->query('UPDATE kolhoz_user SET rubies=4 WHERE id=3'));
            $db->commit();
            do {
                curl_multi_exec($multi,$running);
                if ($running) curl_multi_select($multi,0.1);
            } while ($running);
            $after=$db->query('SELECT rubies,hydropinics_type,hydropinics_time FROM kolhoz_user WHERE id=3')->fetch_assoc();
            $this->assertSame('4',test_amount($after['rubies']));
            $this->assertSame('500',(string)$after['hydropinics_type']);
            $this->assertSame($expires,(int)$after['hydropinics_time']);
        } finally {
            $db->rollback();
            curl_multi_remove_handle($multi,$ch);
            curl_multi_close($multi);
        }
    }

}
