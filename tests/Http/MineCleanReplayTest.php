<?php

declare(strict_types=1);

final class MineCleanReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>99, 'rubies'=>100, 'time_cp2'=>time()+3600, 'count_cp2'=>2,
            'last_recipes'=>4, 'last_soil2'=>5, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->dbExec("INSERT INTO kolhoz_quarry (id,name,`count`,cena) VALUES (1,'Камень',1,1)");
        $this->dbExec('INSERT INTO kolhoz_mine (id,id_user,id_plant2,cultivator2,bomb,time) VALUES (1,3,1,1,1,0),(2,3,0,1,0,0),(3,2,1,1,1,0)');
        $this->loginAs('t_mid');
    }

    private function action(): string
    {
        $body=$this->get('?mymine&clean_mine', false)['body'];
        preg_match('~href="(\\?mymine&clean_mine&ok[^\"]*)"~', $body, $match);
        self::assertArrayHasKey(1, $match);
        return html_entity_decode($match[1]);
    }

    private function snapshot(): array
    {
        $u=$this->user('t_mid');
        return [$u['rubies'], $u['count_cp2'], $u['time_cp2'], $u['last_recipes'], $u['last_soil2'],
            self::db()->query('SELECT * FROM kolhoz_mine ORDER BY id')->fetch_all(MYSQLI_ASSOC),
            $this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim')];
    }

    public function testReplayAfterNewCycleAndFreshConfirmation(): void
    {
        $path=$this->action();
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame('80', $this->user('t_mid')['rubies']);
        $this->dbExec('UPDATE kolhoz_mine SET id_plant2=1,cultivator2=1 WHERE id=1');
        $before=$this->snapshot();
        self::assertSame(409, $this->get($path, false)['code']);
        self::assertSame($before, $this->snapshot());
        self::assertSame(200, $this->get($this->action(), false)['code']);
        self::assertSame('50', $this->user('t_mid')['rubies']);
    }

    public function testCompoundActionCannotRunAnotherMineHandler(): void
    {
        $path=$this->action();
        $before=$this->snapshot();
        self::assertSame(400, $this->get($path.'&bomb=2', false)['code']);
        self::assertSame($before, $this->snapshot());
    }

    public function testCurrentCostInsufficientFundsAndRetry(): void
    {
        $path=$this->action();
        $this->setUser('t_mid', ['rubies'=>'19.999999']);
        $before=$this->snapshot();
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame($before, $this->snapshot());
        $this->setUser('t_mid', ['rubies'=>20]);
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame('0', $this->user('t_mid')['rubies']);
        self::assertSame('3', (string)$this->user('t_mid')['count_cp2']);
    }

    public function testChangedCounterRequiresNewConfirmation(): void
    {
        $path=$this->action();
        $this->setUser('t_mid', ['count_cp2'=>3]);
        $before=$this->snapshot();
        self::assertSame(409, $this->get($path, false)['code']);
        self::assertSame($before, $this->snapshot());
        self::assertSame(200, $this->get($this->action(), false)['code']);
        self::assertSame('70', $this->user('t_mid')['rubies']);
    }

    public function testExpiredCooldownClearsForFreeAndPreservesForeignMine(): void
    {
        $path=$this->action();
        $this->setUser('t_mid', ['time_cp2'=>0]);
        $before=$this->snapshot();
        $started=time();
        self::assertSame(200, $this->get($path, false)['code']);
        $after=$this->snapshot();
        self::assertSame('100', $after[0]);
        self::assertSame('3', (string)$after[1]);
        self::assertGreaterThanOrEqual($started+86400, (int)$after[2]);
        self::assertLessThanOrEqual(time()+86400, (int)$after[2]);
        self::assertSame('4', (string)$after[3]); self::assertSame('5', (string)$after[4]);
        self::assertSame('0', (string)$after[5][0]['id_plant2']);
        self::assertSame('0', (string)$after[5][0]['cultivator2']);
        self::assertSame($before[5][2], $after[5][2]);
    }

    public function testSqlFailureRollsBackPaymentMinesAndClaim(): void
    {
        $path=$this->action(); $before=$this->snapshot();
        self::assertTrue(self::db()->query("CREATE TRIGGER mine_clean_fail BEFORE UPDATE ON kolhoz_mine FOR EACH ROW IF OLD.id=2 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test'; END IF"));
        try {
            self::assertSame(500, $this->get($path, false)['code']);
            self::assertSame($before, $this->snapshot());
        } finally { self::db()->query('DROP TRIGGER IF EXISTS mine_clean_fail'); }
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame('80', $this->user('t_mid')['rubies']);
    }

    public function testCounterOverflowRollsBackAllChanges(): void
    {
        $this->setUser('t_mid', ['rubies'=>'21474836470', 'count_cp2'=>2147483647]);
        $path=$this->action(); $before=$this->snapshot();
        self::assertSame(500, $this->get($path, false)['code']);
        self::assertSame($before, $this->snapshot());
    }

    public function testConcurrentConfirmationsDoNotChargeTwice(): void
    {
        $first=$this->action();
        $jar=tempnam(sys_get_temp_dir(), 'mine-clean-');
        $multi=curl_multi_init(); $handles=[];
        try {
            self::assertTrue(copy($this->jar(), $jar));
            $this->newSession(); $this->loginAs('t_mid'); $second=$this->action();
            self::assertNotSame(file_get_contents($jar), file_get_contents($this->jar()));
            self::assertTrue(self::db()->query('CREATE TRIGGER mine_clean_delay BEFORE UPDATE ON kolhoz_mine FOR EACH ROW DO SLEEP(0.15)'));
            foreach ([[$first,$jar],[$second,$this->jar()]] as [$path,$cookie]) {
                $handle=curl_init(TEST_BASE.'/'.$path);
                curl_setopt_array($handle, [CURLOPT_COOKIEFILE=>$cookie,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15]);
                curl_multi_add_handle($multi,$handle); $handles[]=$handle;
            }
            do { self::assertSame(CURLM_OK,curl_multi_exec($multi,$running)); if ($running) curl_multi_select($multi,0.2); } while ($running);
            $codes=[];
            foreach ($handles as $handle) { self::assertSame('',curl_error($handle)); $codes[]=curl_getinfo($handle,CURLINFO_HTTP_CODE); }
            sort($codes); self::assertSame([302,409],$codes);
            self::assertSame('80', $this->user('t_mid')['rubies']);
            self::assertSame('3', (string)$this->user('t_mid')['count_cp2']);
        } finally {
            foreach ($handles as $handle) curl_multi_remove_handle($multi,$handle);
            curl_multi_close($multi); unlink($jar); self::db()->query('DROP TRIGGER IF EXISTS mine_clean_delay');
        }
    }
}
