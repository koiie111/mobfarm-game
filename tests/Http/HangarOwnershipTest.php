<?php

final class HangarOwnershipTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['gardener' => 0, 'garden_time' => 0]);
        $this->dbExec("INSERT INTO kolhoz_collective (id,name,level,money,rubies) VALUES (9001,'Другой колхоз',10,10000000,10000)");
    }

    private function state(int $id): array
    {
        return [(string)self::db()->query("SELECT money FROM kolhoz_collective WHERE id=$id")->fetch_row()[0],
            (int)self::db()->query("SELECT COUNT(*) FROM kolhoz_collective_heli WHERE id_collective=$id")->fetch_row()[0]];
    }

    private function placePath(): string
    {
        $page=$this->get('?collective=1&hangar&buy_place')['body'];
        self::assertSame(1,preg_match('/hangar&buy_place&ok&t=[a-f0-9]{64}&once=([a-f0-9]{64})/',$page,$match));
        return '?collective=1&hangar&buy_place&ok&once='.$match[1].'&t='.$this->csrfToken();
    }

    private function buy(int $id): void
    {
        $this->get('?collective='.$id.'&hangar&buy_place&ok&t='.$this->csrfToken(), false);
    }

    public function testChairmanCannotSpendOtherCollectivesMoney(): void
    {
        $this->loginAs('t_mid');
        $before=$this->state(9001);
        $this->buy(9001);
        $this->assertSame($before, $this->state(9001));
    }

    public function testChairmanCanBuyForOwnCollective(): void
    {
        $this->loginAs('t_mid');
        [$money,$places]=$this->state(1);
        $this->get($this->placePath(),false);
        $this->assertSame([(string)((int)$money-1000000),$places+1], $this->state(1));
    }

    public function testOrdinaryMemberAndNonmemberCannotBuy(): void
    {
        $this->loginAs('t_rich');
        $before=$this->state(1);
        $this->buy(1);
        $this->assertSame($before, $this->state(1));
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user=4');
        $this->buy(1);
        $this->assertSame($before, $this->state(1));
    }
    public function testConcurrentRoleChangeUsesCollectiveThenMemberLock(): void
    {
        $this->loginAs('t_mid');
        $this->dbExec('UPDATE kolhoz_user SET gardener=0,trofim=0,workman=0 WHERE id=3');
        $path=$this->placePath();
        $before=$this->state(1);
        $db=self::db();
        $db->query('SET SESSION innodb_lock_wait_timeout=2');
        $db->begin_transaction();
        $db->query('SELECT id FROM kolhoz_collective WHERE id=1 FOR UPDATE');
        $ch=curl_init(TEST_BASE.'/'.$path);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_COOKIEFILE=>$this->jar(), CURLOPT_TIMEOUT=>20]);
        $multi=curl_multi_init();
        curl_multi_add_handle($multi, $ch);
        try {
            $waiting=false;
            $deadline=microtime(true)+10;
            do {
                curl_multi_exec($multi, $running);
                $rows=$db->query('SHOW FULL PROCESSLIST');
                while ($row=$rows->fetch_assoc()) {
                    $sql=$row['Info'] ?? '';
                    if (str_contains($sql, '`kolhoz_collective`') && (str_contains($sql, 'FOR UPDATE') || str_contains($sql, 'SET `money`'))) {
                        $waiting=true;
                        break;
                    }
                }
                if (!$waiting) usleep(50000);
            } while (!$waiting && $running && microtime(true)<$deadline);
            $this->assertTrue($waiting, 'Покупка должна ждать блокировку колхоза');
            $changed=false;
            try { $changed=(bool)$db->query("UPDATE kolhoz_collective_user SET status='7' WHERE id_user=3 AND id_collective=1"); }
            catch (mysqli_sql_exception $e) { if ($e->getCode()!==1205) throw $e; }
            $this->assertTrue($changed, 'Пока колхоз заблокирован, покупка не должна удерживать участника');
            $db->commit();
            do {
                curl_multi_exec($multi, $running);
                if ($running) curl_multi_select($multi, 0.1);
            } while ($running);
            $this->assertSame($before, $this->state(1));
        } finally {
            $db->rollback();
            curl_multi_remove_handle($multi, $ch);
            curl_multi_close($multi);
        }
    }

}
