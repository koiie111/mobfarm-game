<?php

final class MineBulkWorkTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>99, 'mine'=>1, 'last_mine'=>1, 'money'=>200,
            'rating'=>0, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->dbExec("INSERT INTO kolhoz_quarry (id,name,`count`,cena,rating,time) VALUES (1,'Камень',1,100.9,1,600),(2,'Руда',1,50,1,600)");
        $this->dbExec('INSERT INTO kolhoz_mine (id,id_user,id_plant2,bomb) VALUES (1,3,0,1),(2,3,0,1),(3,3,0,0),(4,3,2,1),(5,2,0,1)');
        $this->loginAs('t_mid');
    }

    private function link(): string
    {
        preg_match("~href='(\\?mymine&hat_work_all&once=[a-f0-9]{64}&t=[a-f0-9]{64})'~", $this->get('?mymine', false)['body'], $match);
        self::assertArrayHasKey(1, $match);
        return $match[1];
    }

    public function testExperienceAddsBonusesBeforeCalendar(): void
    {
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user=3');
        $this->setUser('t_mid', ['scarecrow_time'=>0, 'time_drakon'=>time()+3600, 'expdouble'=>date('D')]);
        $this->get($this->link(), false);
        self::assertSame(16, (int)$this->user('t_mid')['rating']);
    }

    public function testLargeFractionalCatalogExperienceIsExact(): void
    {
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user=3');
        $this->dbExec('UPDATE kolhoz_quarry SET rating=? WHERE id=1', ['9007199254740993.123456']);
        $this->setUser('t_mid', ['scarecrow_time'=>0, 'time_drakon'=>time()+3600, 'expdouble'=>date('D')]);
        $this->get($this->link(), false);
        self::assertSame('144115188075855889.975296', test_amount($this->user('t_mid')['rating']));
    }

    public function testSingleMinePreservesLargeFractionalExperience(): void
    {
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user=3');
        $this->dbExec('UPDATE kolhoz_quarry SET rating=? WHERE id=1', ['9007199254740993.123456']);
        $this->setUser('t_mid', ['scarecrow_time'=>0, 'time_drakon'=>time()+3600, 'expdouble'=>date('D')]);
        $this->get($this->singleLink(),false);
        self::assertSame('72057594037927944.987648', test_amount($this->user('t_mid')['rating']));
    }

    private function singleLink(): string
    {
        $body=$this->get('?mymine&hat_work=1',false)['body'];
        preg_match("~href=['\"](\\?mymine&hat_work=1&select=1&once=[a-f0-9]{64}&t=[a-f0-9]{64})['\"]~",$body,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }

    private function snapshot(): array
    {
        $player = $this->user('t_mid');
        return [$player['money'], $player['rating'], $player['last_mine'],
            self::db()->query('SELECT * FROM kolhoz_mine ORDER BY id')->fetch_all(MYSQLI_ASSOC),
            $this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim')];
    }

    public function testExactCostRollbackRetryAndReplay(): void
    {
        $path = $this->link();
        // Цена меняется после выдачи ссылки. Округляем вниз на одну шахту до умножения.
        $this->dbExec("UPDATE kolhoz_quarry SET cena='9223372036854775808.999999' WHERE id=1");
        $this->setUser('t_mid', ['money'=>'18446744073709551615.999999']);
        $before = $this->snapshot();
        $response = $this->get($path, false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString('<span>0.000001</span>', $response['body']);
        self::assertSame($before, $this->snapshot());

        $this->setUser('t_mid', ['money'=>'18446744073709551616.000001']);
        $before = $this->snapshot();
        self::assertTrue(self::db()->query("CREATE TRIGGER mine_bulk_fail BEFORE UPDATE ON kolhoz_mine FOR EACH ROW IF OLD.id=2 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test'; END IF"));
        try {
            self::assertSame(500, $this->get($path, false)['code']);
            self::assertSame($before, $this->snapshot());
        } finally {
            self::db()->query('DROP TRIGGER IF EXISTS mine_bulk_fail');
        }
        self::assertSame(200, $this->get($path, false)['code']);
        $after = $this->snapshot();
        self::assertSame('0.000001', $after[0]);
        self::assertEquals([1,1,0,2,0], array_column($after[3], 'id_plant2'));
        self::assertSame(array_slice($before[3], 2), array_slice($after[3], 2));
        $this->dbExec('UPDATE kolhoz_mine SET id_plant2=0 WHERE id IN (1,2)');
        $this->setUser('t_mid', ['money'=>300]);
        $before = $this->snapshot();
        self::assertSame(409, $this->get($path, false)['code']);
        self::assertSame($before, $this->snapshot());
        $this->dbExec('UPDATE kolhoz_quarry SET cena=100 WHERE id=1');
        self::assertSame(200, $this->get($this->link(), false)['code']);
        self::assertSame('100', $this->user('t_mid')['money']);
    }

    public function testOldBulkTokenCannotBecomeASelectionPage(): void
    {
        $path=$this->link();
        self::assertSame(200,$this->get($path,false)['code']);
        $this->setUser('t_mid',['last_mine'=>0]);
        self::assertSame(409,$this->get($path,false)['code']);
    }

    public function testNewSelectionAndChangedResource(): void
    {
        $old = $this->link();
        $this->setUser('t_mid', ['last_mine'=>2]);
        $before = $this->snapshot();
        self::assertSame(409, $this->get($old, false)['code']);
        self::assertSame($before, $this->snapshot());
        $this->setUser('t_mid', ['last_mine'=>0]);
        $body = $this->get($this->link(), false)['body'];
        preg_match("~href='(\\?mymine&hat_work_all&select=2&once=[a-f0-9]{64}&t=[a-f0-9]{64})'~", $body, $match);
        self::assertArrayHasKey(1, $match);
        self::assertSame(200, $this->get($match[1], false)['code']);
        self::assertSame('100', $this->user('t_mid')['money']);
        self::assertEquals([2,2,0,2,0], array_column($this->snapshot()[3], 'id_plant2'));
    }

    public function testBulkRacingSingleAndBulk(): void
    {
        foreach ([true, false] as $single) {
            $this->dbExec('UPDATE kolhoz_mine SET id_plant2=0 WHERE id IN (1,2)');
            $this->setUser('t_mid', ['money'=>200]);
            $first = $this->link();
            $jar = tempnam(sys_get_temp_dir(), 'mine-session-');
            $multi = curl_multi_init();
            $handles = [];
            try {
                self::assertTrue(copy($this->jar(), $jar));
                $this->newSession();
                $this->loginAs('t_mid');
                $second = $single ? $this->singleLink() : $this->link();
                self::assertNotSame(file_get_contents($jar), file_get_contents($this->jar()));
                self::assertTrue(self::db()->query('CREATE TRIGGER mine_delay BEFORE UPDATE ON kolhoz_mine FOR EACH ROW DO SLEEP(0.15)'));
                foreach ([[$first,$jar], [$second,$this->jar()]] as [$path,$cookie]) {
                    $handle = curl_init(TEST_BASE.'/'.$path);
                    curl_setopt_array($handle, [CURLOPT_COOKIEFILE=>$cookie, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>15]);
                    curl_multi_add_handle($multi, $handle);
                    $handles[] = $handle;
                }
                do {
                    self::assertSame(CURLM_OK, curl_multi_exec($multi, $running));
                    if ($running) curl_multi_select($multi, 0.2);
                } while ($running);
                foreach ($handles as $handle) {
                    self::assertSame('', curl_error($handle));
                    self::assertContains(curl_getinfo($handle, CURLINFO_HTTP_CODE), [200, 302]);
                }
                self::assertSame('0', $this->user('t_mid')['money']);
                self::assertEquals([1,1,0,2,0], array_column($this->snapshot()[3], 'id_plant2'));
            } finally {
                foreach ($handles as $handle) curl_multi_remove_handle($multi, $handle);
                curl_multi_close($multi);
                unlink($jar);
                self::db()->query('DROP TRIGGER IF EXISTS mine_delay');
            }
        }
    }
}
