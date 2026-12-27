<?php

final class GardenerManagementTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->dbExec('UPDATE kolhoz_user SET gardener=0,garden_time=0,trofim=0,workman=0 WHERE id=3');
        $this->loginAs('t_mid');
        $this->dbExec('UPDATE kolhoz_user SET last_plant=0,last_soil=0,money=5000,rubies=500 WHERE id=3');
    }

    private function hireLink(): string
    {
        $body=$this->decodedLinks($this->get('?shop=gardener&sell=3&tim=1',false)['body']);
        preg_match("~href=['\"](\\?shop=gardener&sell=3&tim=1&guardok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$body,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }

    private function state(): array
    {
        return self::db()->query('SELECT gardener,garden_time,money,rubies FROM kolhoz_user WHERE id=3')->fetch_assoc();
    }

    public function testDismissalRequiresCsrfAndDoesNotRefund(): void
    {
        $until=time()+3600;
        $this->dbExec('UPDATE kolhoz_user SET gardener=3,garden_time=? WHERE id=3',[$until]);
        $before=$this->state();
        $path='?shop=gardener&id=3&fire=1&worker=3&until='.$until;
        $this->assertSame(403,$this->get($path,false)['code']);
        $this->assertSame($before,$this->state());
        $page=$this->get('?shop=gardener&id=3',false);
        $this->assertStringContainsString('fire=1&worker=3&until='.$until.'&t='.$this->csrfToken(),$page['body']);
        $this->get($path.'&t='.$this->csrfToken(),false);
        $after=$this->state();
        $this->assertSame('0',(string)$after['gardener']);
        $this->assertSame('0',(string)$after['garden_time']);
        $this->assertSame($before['money'],$after['money']);
        $this->assertSame($before['rubies'],$after['rubies']);
        $this->get($path.'&t='.$this->csrfToken(),false);
        $this->assertSame($after,$this->state());
    }

    public function testStaleDismissalDoesNotCancelPaidRenewal(): void
    {
        $until=time()+3600;
        $this->dbExec('UPDATE kolhoz_user SET gardener=3,garden_time=? WHERE id=3',[$until]);
        $path='?shop=gardener&id=3&fire=1&worker=3&until='.$until.'&t='.$this->csrfToken();
        $this->get($this->hireLink(),false);
        $afterHire=$this->state();
        $this->assertSame('437',test_amount($afterHire['rubies']));
        $this->assertSame($until+10800,(int)$afterHire['garden_time']);
        $this->get($path,false);
        $this->assertSame($afterHire,$this->state());
    }

    public function testInsufficientPlantingStatusTracksCurrentAction(): void
    {
        $this->dbExec('UPDATE kolhoz_user SET gardener=3,garden_time=?,last_plant=5,last_soil=0,money=40,seeder=0 WHERE id=3',[time()+3600]);
        $this->dbExec('UPDATE kolhoz_plant SET cena=100 WHERE id=5');
        $this->dbExec("UPDATE kolhoz_ground SET id_plant=0,cultivator='1' WHERE id=4");
        $page=$this->get('?shop=gardener&id=3',false);
        $this->assertStringContainsString('Посадка: не хватает 60 монет',$page['body']);
        $this->dbExec('UPDATE kolhoz_user SET money=1000,worker_next_tick_us=0 WHERE id=3');
        $page=$this->get('?shop=gardener&id=3',false);
        $this->assertStringNotContainsString('Посадка: не хватает',$page['body']);
        $this->assertSame('5',(string)self::db()->query('SELECT id_plant FROM kolhoz_ground WHERE id=4')->fetch_row()[0]);
    }

    public function testInsufficientFertilizerStatusIsSpecific(): void
    {
        $this->dbExec('UPDATE kolhoz_user SET gardener=3,garden_time=?,last_plant=0,last_soil=1,money=40 WHERE id=3',[time()+3600]);
        $this->dbExec('UPDATE kolhoz_soil SET cena=100 WHERE id=1');
        $this->dbExec("UPDATE kolhoz_ground SET id_plant=5,soil='0',time_soil=0,time_water=?,time=? WHERE id=3",[time()+3600,time()+50000]);
        $page=$this->get('?shop=gardener&id=3',false);
        $this->assertStringContainsString('Удобрение: не хватает 60 монет',$page['body']);
    }
    public function testPlantingStatusUsesDiscountAndAllPendingGrounds(): void
    {
        $this->dbExec('UPDATE kolhoz_user SET gardener=2,garden_time=?,last_plant=5,last_soil=0,money=50,seeder=2 WHERE id=3',[time()+3600]);
        $this->dbExec('UPDATE kolhoz_plant SET cena=100 WHERE id=5');
        $this->dbExec("UPDATE kolhoz_ground SET id_plant=0,cultivator='1' WHERE id=4");
        $this->dbExec("INSERT INTO kolhoz_ground (id,id_user,id_plant,cultivator) VALUES (9001,3,0,'1')");
        $page=$this->get('?shop=gardener&id=2',false);
        $this->assertStringContainsString('Посадка: не хватает 130 монет',$page['body']);
    }

    public function testConcurrentHireAndDismissalKeepPaidWorker(): void
    {
        $until=time()+3600;
        $this->dbExec('UPDATE kolhoz_user SET gardener=3,garden_time=? WHERE id=3',[$until]);
        $fireToken=$this->csrfToken();
        $fireJar=tempnam(sys_get_temp_dir(),'fire_');
        copy($this->jar(),$fireJar);
        $this->newSession();
        $this->loginAs('t_mid');
        $hirePath=$this->hireLink();
        $db=self::db();
        $db->begin_transaction();
        $db->query('SELECT id FROM kolhoz_user WHERE id=3 FOR UPDATE');
        $fire=curl_init(TEST_BASE.'/?shop=gardener&id=3&fire=1&worker=3&until='.$until.'&t='.$fireToken);
        $hire=curl_init(TEST_BASE.'/'.$hirePath);
        foreach ([[$fire,$fireJar],[$hire,$this->jar()]] as [$ch,$jar]) {
            curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$jar,CURLOPT_TIMEOUT=>20]);
        }
        $multi=curl_multi_init();
        curl_multi_add_handle($multi,$fire);
        curl_multi_add_handle($multi,$hire);
        try {
            $waiting=0;
            $deadline=microtime(true)+10;
            do {
                curl_multi_exec($multi,$running);
                $waiting=0;
                $rows=$db->query('SHOW FULL PROCESSLIST');
                while ($row=$rows->fetch_assoc()) {
                    $sql=$row['Info'] ?? '';
                    if (str_contains($sql,'UPDATE `kolhoz_user`') || (str_contains($sql,'FROM `kolhoz_user`') && str_contains($sql,'FOR UPDATE'))) $waiting++;
                }
                if ($waiting<2) usleep(50000);
            } while ($waiting<2 && $running && microtime(true)<$deadline);
            $this->assertSame(2,$waiting,'Оба запроса должны дождаться блокировки игрока');
            $db->commit();
            do {
                curl_multi_exec($multi,$running);
                if ($running) curl_multi_select($multi,0.1);
            } while ($running);
            $after=$this->state();
            $this->assertSame('437',test_amount($after['rubies']));
            $this->assertSame('3',(string)$after['gardener']);
            $this->assertGreaterThanOrEqual(time()+10790,(int)$after['garden_time']);
        } finally {
            $db->rollback();
            foreach ([$fire,$hire] as $ch) { curl_multi_remove_handle($multi,$ch); }
            curl_multi_close($multi);
            unlink($fireJar);
        }
    }

}
