<?php

final class TalismanRentalTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->dbExec('UPDATE kolhoz_user SET gardener=0,trofim=0,workman=0 WHERE id=3');
        $this->loginAs('t_mid');
    }

    private function confirmation(): string
    {
        $page=$this->get('?shop=talisman&arend=1',false)['body'];
        preg_match("~href=['\"](\?shop=talisman&arend=1&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$this->decodedLinks($page),$m);
        self::assertNotEmpty($m);
        return $m[1];
    }

    private function rent(): array
    {
        $before=$this->user('t_mid')['zkl'];
        if ((int)$before<1) $this->setUser('t_mid',['zkl'=>1]);
        $confirmation=$this->confirmation();
        if ((int)$before<1) $this->setUser('t_mid',['zkl'=>$before]);
        $this->get($confirmation,false);
        return self::db()->query('SELECT zkl,double_res FROM kolhoz_user WHERE id=3')->fetch_assoc();
    }

    public function testReplayRejectsSecondExtension(): void
    {
        $expires=time()+3600;
        $this->dbExec('UPDATE kolhoz_user SET zkl=3,double_res=? WHERE id=3',[$expires]);
        $path=$this->confirmation();
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame($expires+259200,(int)$this->dbValue('SELECT double_res FROM kolhoz_user WHERE id=3'));
        self::assertSame(2,(int)$this->user('t_mid')['zkl']);
        self::assertSame(200,$this->get($this->confirmation(),false)['code']);
        self::assertSame($expires+518400,(int)$this->dbValue('SELECT double_res FROM kolhoz_user WHERE id=3'));
        self::assertSame(1,(int)$this->user('t_mid')['zkl']);
    }

    public function testRenewalAccumulatesAndChargesEachPurchase(): void
    {
        $expires=time()+3600;
        $this->dbExec('UPDATE kolhoz_user SET zkl=3,double_res=? WHERE id=3',[$expires]);
        $first=$this->rent();
        $this->assertSame('2',(string)$first['zkl']);
        $this->assertSame($expires+259200,(int)$first['double_res']);
        $second=$this->rent();
        $this->assertSame('1',(string)$second['zkl']);
        $this->assertSame($expires+518400,(int)$second['double_res']);
    }

    public function testInsufficientFundsDoNotExtend(): void
    {
        $expires=time()+3600;
        $this->dbExec('UPDATE kolhoz_user SET zkl=0,double_res=? WHERE id=3',[$expires]);
        $after=$this->rent();
        $this->assertSame('0',(string)$after['zkl']);
        $this->assertSame($expires,(int)$after['double_res']);
    }

    public function testOutOfRangeExpiryRollsBackPayment(): void
    {
        $this->dbExec('UPDATE kolhoz_user SET zkl=3,double_res=2147483647 WHERE id=3');
        $after=$this->rent();
        $this->assertSame('3',(string)$after['zkl']);
        $this->assertSame(2147483647,(int)$after['double_res']);
    }
    public function testConcurrentSpendUsesCurrentBalance(): void
    {
        $expires=time()+3600;
        $this->dbExec('UPDATE kolhoz_user SET zkl=3,double_res=? WHERE id=3',[$expires]);
        $confirmation=$this->confirmation();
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
            $this->assertTrue($db->query('UPDATE kolhoz_user SET zkl=0 WHERE id=3'));
            $db->commit();
            do {
                curl_multi_exec($multi,$running);
                if ($running) curl_multi_select($multi,0.1);
            } while ($running);
            $after=$db->query('SELECT zkl,double_res FROM kolhoz_user WHERE id=3')->fetch_assoc();
            $this->assertSame('0',(string)$after['zkl']);
            $this->assertSame($expires,(int)$after['double_res']);
        } finally {
            $db->rollback();
            curl_multi_remove_handle($multi,$ch);
            curl_multi_close($multi);
        }
    }

}
