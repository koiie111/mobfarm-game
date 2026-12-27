<?php

final class WindmillRentalTest extends HttpTestCase
{
    private string $lastConfirmation;
    protected function setUp(): void
    {
        self::resetDb();
        $this->dbExec('UPDATE kolhoz_user SET gardener=0,trofim=0,workman=0 WHERE id=3');
        $this->loginAs('t_mid');
    }

    private function confirmation(int $option): string
    {
        $page=$this->get('?shop=vetriak&arend='.$option,false)['body'];
        preg_match("~href=['\"](\?shop=vetriak&arend=".$option."&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$this->decodedLinks($page),$m);
        self::assertNotEmpty($m);
        return $m[1];
    }

    private function rent(int $option): array
    {
        [$currency,$price]=[1=>['money',100000],2=>['rubies',3],3=>['rubies',9],4=>['rubies',30],5=>['rubies',66]][$option];
        $before=$this->user('t_mid')[$currency];
        if ((int)$before<$price) $this->setUser('t_mid',[$currency=>$price]);
        $this->lastConfirmation=$this->confirmation($option);
        if ((int)$before<$price) $this->setUser('t_mid',[$currency=>$before]);
        $this->get($this->lastConfirmation,false);
        return self::db()->query('SELECT money,rubies,vetriak_time,vetriak_day,pugach,botanik FROM kolhoz_user WHERE id=3')->fetch_assoc();
    }

    public function testCoinRentalEnforcesCooldownAndChargesOnce(): void
    {
        $this->dbExec('UPDATE kolhoz_user SET money=500000,vetriak_time=0,vetriak_day=0,pugach=10,botanik=10 WHERE id=3');
        $before=time();
        $first=$this->rent(1);
        $this->assertSame('400000',test_amount($first['money']));
        $this->assertSame('11',(string)$first['pugach']);
        $this->assertSame('10',(string)$first['botanik']);
        $this->assertGreaterThanOrEqual($before+3600,(int)$first['vetriak_time']);
        $this->assertGreaterThanOrEqual($before+43200,(int)$first['vetriak_day']);
        self::assertSame(409,$this->get($this->lastConfirmation,false)['code']);
        $this->assertSame($first,self::db()->query('SELECT money,rubies,vetriak_time,vetriak_day,pugach,botanik FROM kolhoz_user WHERE id=3')->fetch_assoc());
    }

    public function testRubyConfirmationRejectsReplayAndAllowsNewRental(): void
    {
        $expires=time()+3600;
        $this->dbExec('UPDATE kolhoz_user SET rubies=20,vetriak_time=?,pugach=10,botanik=10 WHERE id=3',[$expires]);
        $path=$this->confirmation(2);
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame($expires+3600,(int)$this->dbValue('SELECT vetriak_time FROM kolhoz_user WHERE id=3'));
        self::assertSame(17,(int)$this->user('t_mid')['rubies']);
        self::assertSame(200,$this->get($this->confirmation(2),false)['code']);
        self::assertSame($expires+7200,(int)$this->dbValue('SELECT vetriak_time FROM kolhoz_user WHERE id=3'));
        self::assertSame(14,(int)$this->user('t_mid')['rubies']);
    }

    public function testRubyRentalsAccumulateAndInsufficientFundsDoNotChange(): void
    {
        $expires=time()+3600;
        $this->dbExec('UPDATE kolhoz_user SET rubies=20,vetriak_time=?,pugach=10,botanik=10 WHERE id=3',[$expires]);
        $first=$this->rent(3);
        $this->assertSame('11',test_amount($first['rubies']));
        $this->assertSame('12',(string)$first['pugach']);
        $this->assertSame('12',(string)$first['botanik']);
        $this->assertSame($expires+18000,(int)$first['vetriak_time']);
        $second=$this->rent(3);
        $this->assertSame($expires+36000,(int)$second['vetriak_time']);
        $this->dbExec('UPDATE kolhoz_user SET rubies=0 WHERE id=3');
        $after=$this->rent(3);
        $this->assertSame('0',test_amount($after['rubies']));
        $this->assertSame((int)$second['vetriak_time'],(int)$after['vetriak_time']);
    }

    public function testRubyRentalPreservesUnsetDailyLimit(): void
    {
        $this->dbExec('UPDATE kolhoz_user SET rubies=20,vetriak_day=NULL WHERE id=3');
        $after=$this->rent(2);
        $this->assertNull($after['vetriak_day']);
    }

    public function testOverflowRollsBackPaymentAndExpiry(): void
    {
        $expires=time()+3600;
        $this->dbExec('UPDATE kolhoz_user SET rubies=20,vetriak_time=?,pugach=2147483647,botanik=10 WHERE id=3',[$expires]);
        $after=$this->rent(3);
        $this->assertSame('20',test_amount($after['rubies']));
        $this->assertSame($expires,(int)$after['vetriak_time']);
        $this->assertSame('2147483647',(string)$after['pugach']);
        $this->assertSame('10',(string)$after['botanik']);
    }
    public function testConcurrentCooldownIsRecheckedBeforePayment(): void
    {
        $expires=time()+3600;
        $this->dbExec('UPDATE kolhoz_user SET money=500000,vetriak_time=?,vetriak_day=0,pugach=10 WHERE id=3',[$expires]);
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
            $this->assertTrue($db->query('UPDATE kolhoz_user SET vetriak_day='.(time()+43200).' WHERE id=3'));
            $db->commit();
            do {
                curl_multi_exec($multi,$running);
                if ($running) curl_multi_select($multi,0.1);
            } while ($running);
            $after=$db->query('SELECT money,vetriak_time,pugach FROM kolhoz_user WHERE id=3')->fetch_assoc();
            $this->assertSame('500000',test_amount($after['money']));
            $this->assertSame('10',(string)$after['pugach']);
            $this->assertSame($expires,(int)$after['vetriak_time']);
        } finally {
            $db->rollback();
            curl_multi_remove_handle($multi,$ch);
            curl_multi_close($multi);
        }
    }

}
