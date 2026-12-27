<?php
// ECO-03.03.05: характеризация расчётов автоматических работников на анонимной фикстуре.

final class WorkerEconomyTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->setUser('t_mid', [
            'rating' => 100, 'money' => 1000, 'gardener' => 0, 'garden_time' => 0,
            'worker_next_tick_us' => 0, // Экономический сценарий начинается с доступного запуска.
            'trofim' => 0, 'trofim_time' => 0, 'workman' => 0, 'workman_time' => 0,
            'fooder' => 0, 'conveyor' => 0, 'hydropinics_time' => 0, 'scarecrow_time' => 0,
            'vetriak_time' => 0, 'expdouble' => date('D') === 'Mon' ? 'Tue' : 'Mon',
        ]);
        self::db()->query('DELETE FROM kolhoz_collective_user WHERE id_user = 3');
        foreach (['kolhoz_ground', 'kolhoz_ground_f', 'kolhoz_petground', 'kolhoz_warehouse'] as $table) {
            self::db()->query("DELETE FROM `$table` WHERE id_user = 3");
        }
    }

    public function testWorkersDoNotReuseEachOthersTemporaryExperienceBonuses(): void
    {
        $awards=[];
        foreach (['gardener','trofim','both'] as $scenario) {
            $now=time();
            $this->setUser('t_mid', [
                'rating'=>100, 'worker_next_tick_us'=>0, 'cultivator'=>3, 'last_plant'=>0, 'last_soil'=>0,
                'last_plant_f'=>0, 'last_soil_f'=>0,
                'gardener'=>$scenario==='trofim' ? 0 : 2, 'garden_time'=>$now+3600,
                'trofim'=>$scenario==='gardener' ? 0 : 1, 'trofim_time'=>$now+3600,
            ]);
            self::db()->query('DELETE FROM kolhoz_ground WHERE id_user=3');
            self::db()->query('DELETE FROM kolhoz_ground_f WHERE id_user=3');
            if ($scenario!=='trofim') $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,time) VALUES (3,0,'0',0)");
            if ($scenario!=='gardener') $this->dbExec("INSERT INTO kolhoz_ground_f (id_user,id_plant,cultivator,time) VALUES (3,0,'0',0)");
            $this->assertSame(200,$this->get('?forum',false)['code']);
            $awards[$scenario]=(float)$this->user('t_mid')['rating']-100;
        }
        $this->assertEquals($awards['gardener']+$awards['trofim'],$awards['both']);
    }

    public function testMissingCatalogPlantIsShownAsOccupied(): void
    {
        $this->setUser('t_mid',['gardener'=>0,'garden_time'=>0]);
        $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,time) VALUES (3,999999,'1',?)",[time()+3600]);
        $groundId=(int)$this->dbValue('SELECT id FROM kolhoz_ground WHERE id_user=3');
        $page=$this->get('?myfarm',false);
        self::assertSame(200,$page['code']);
        self::assertStringContainsString('Неизвестное растение',$page['body']);
        self::assertStringNotContainsString('?myfarm&amp;seat='.$groundId,$page['body']);
        self::assertStringNotContainsString('?myfarm&seat='.$groundId,$page['body']);
        self::assertSame(999999,(int)$this->dbValue('SELECT id_plant FROM kolhoz_ground WHERE id=?',[$groundId]));
    }

    public function testGardenerSkipsMissingPlantWithoutSpending(): void
    {
        $this->setUser('t_mid', ['gardener' => 2, 'garden_time' => time() + 3600, 'last_plant' => 999999]);
        $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator) VALUES (3,0,'1')");
        $before = $this->user('t_mid');
        $this->assertSame(200, $this->get('?forum', false)['code']);
        $after = $this->user('t_mid');
        $this->assertSame($before['money'], $after['money']);
        $this->assertSame($before['rating'], $after['rating']);
        $this->assertSame(0, (int)$this->dbValue('SELECT id_plant FROM kolhoz_ground WHERE id_user = 3'));
    }

    public function testGardenerHarvestExperienceUsesDoubleDay(): void
    {
        $this->setUser('t_mid', ['gardener'=>2, 'garden_time'=>time()+3600, 'last_plant'=>0, 'last_soil'=>0, 'expdouble'=>date('D')]);
        $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,soil,time,time_water) VALUES (3,5,'1',0,0)");
        $this->dbExec('UPDATE kolhoz_plant SET count=10 WHERE id=5');
        $count=10;
        $this->get('?forum', false);
        self::assertSame(100+2*$count, (int)$this->user('t_mid')['rating']);
    }

    public function testGardenerHarvestAppliesUniversalBonuses(): void
    {
        $now=time();
        $this->setUser('t_mid', ['gardener'=>2,'garden_time'=>$now+3600,'last_plant'=>0,'last_soil'=>0,'expdouble'=>date('D'),
            'scarecrow_time'=>$now+3600,'vetriak_time'=>$now+3600,'time_drakon'=>$now+3600]);
        $this->dbExec('UPDATE kolhoz_plant SET count=10 WHERE id=5');
        $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,soil,time,time_water) VALUES (3,5,'1',0,0)");
        $this->get('?forum',false);
        self::assertSame(260,(int)$this->user('t_mid')['rating']);
    }

    public function testGardenerWaterAddsBonusesOncePerBed(): void
    {
        $now=time();
        $this->setUser('t_mid', ['gardener'=>1, 'garden_time'=>$now+3600, 'scarecrow_time'=>$now+3600, 'vetriak_time'=>$now+3600, 'expdouble'=>date('D')]);
        $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,soil,time,time_water) VALUES (3,5,'1',?,0),(3,5,'1',?,0)", [$now+3600,$now+3600]);
        $this->get('?forum', false);
        self::assertSame(200, (int)$this->user('t_mid')['rating']);
    }

    public function testGardenerWateringTwoBeds(): void
    {
        $this->setUser('t_mid', ['gardener' => 1, 'garden_time' => time() + 3600]);
        $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,soil,time,time_water) VALUES (3,1,'1',?,0),(3,1,'1',?,0)", [time() + 3600, time() + 3600]);
        $this->assertSame(200, $this->get('?forum', false)['code']);
        $this->assertSame(110, (int)$this->user('t_mid')['rating']);
    }

    public function testTrofimHarvestsMatureFishDuringVisitAlongsideGardener(): void
    {
        $now=time();
        $this->setUser('t_mid', ['trofim'=>1, 'trofim_time'=>$now+3600, 'gardener'=>1, 'garden_time'=>$now+3600, 'last_plant_f'=>0, 'last_soil_f'=>0]);
        $this->dbExec('UPDATE kolhoz_fish SET count=10 WHERE id=1');
        $this->dbExec("INSERT INTO kolhoz_ground_f (id_user,id_plant,soil,time,time_water) VALUES (3,1,'1',0,0)");
        $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,soil,time,time_water) VALUES (3,5,'1',?,0)", [$now+3600]);
        self::assertSame(0, (int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user=3 AND fish='1'"));
        self::assertSame(200, $this->get('?forum', false)['code']);
        self::assertSame(10, (int)$this->dbValue("SELECT count FROM kolhoz_warehouse WHERE id_user=3 AND fish='1' AND id_plant=1"));
        self::assertSame(0, (int)$this->dbValue('SELECT id_plant FROM kolhoz_ground_f WHERE id_user=3'));
        $this->setUser('t_mid', ['worker_next_tick_us'=>0]);
        $this->get('?forum', false);
        self::assertSame(10, (int)$this->dbValue("SELECT count FROM kolhoz_warehouse WHERE id_user=3 AND fish='1' AND id_plant=1"));
    }

    public function testTrofimWateringTwoPonds(): void
    {
        $this->setUser('t_mid', ['trofim' => 1, 'trofim_time' => time() + 3600]);
        $this->dbExec("INSERT INTO kolhoz_ground_f (id_user,id_plant,soil,time,time_water) VALUES (3,1,'1',?,0),(3,1,'1',?,0)", [time() + 3600, time() + 3600]);
        $this->assertSame(200, $this->get('?forum', false)['code']);
        $this->assertSame(110, (int)$this->user('t_mid')['rating']);
    }

    public function testMarfaAddsFoodBonusesBeforeDoubleDay(): void
    {
        $now=time();
        $this->setUser('t_mid', ['workman'=>1, 'workman_time'=>$now+3600, 'fooder'=>1, 'scarecrow_time'=>$now+3600, 'vetriak_time'=>$now+3600, 'expdouble'=>date('D')]);
        $this->dbExec('UPDATE kolhoz_pet SET rating=100 WHERE id=1');
        $this->dbExec('INSERT INTO kolhoz_petground (id_user,id_pet,level,time,last_rf) VALUES (3,1,1,?,?)', [$now-1,$now]);
        $this->dbExec('INSERT INTO kolhoz_warehouse (id_user,id_plant,count) VALUES (3,1,3)');
        $this->get('?forum', false);
        self::assertEqualsWithDelta(1120, (float)$this->user('t_mid')['rating'], 0.001);
    }

    public function testMarfaPreservesLargeExactExperience(): void
    {
        $now=time();
        $this->setUser('t_mid', ['rating'=>0, 'workman'=>1, 'workman_time'=>$now+3600, 'fooder'=>1, 'expdouble'=>date('D',$now+86400)]);
        $this->dbExec('UPDATE kolhoz_pet SET rating=? WHERE id=1', ['9007199254740993']);
        $this->dbExec('INSERT INTO kolhoz_petground (id_user,id_pet,level,time,last_rf) VALUES (3,1,1,?,?)', [$now-1,$now]);
        $this->dbExec('INSERT INTO kolhoz_warehouse (id_user,id_plant,count) VALUES (3,1,3)');
        $this->get('?forum',false);
        self::assertSame('9907919180215092.3', test_amount($this->user('t_mid')['rating']));
    }

    public function testMarfaFeedingWithInsufficientFood(): void
    {
        $now = time();
        $this->setUser('t_mid', ['workman' => 1, 'workman_time' => $now + 3600, 'fooder' => 1]);
        $this->dbExec('INSERT INTO kolhoz_petground (id_user,id_pet,level,time,last_rf) VALUES (3,1,1,?,?),(3,1,1,?,?)', [$now - 1, $now, $now - 1, $now]);
        self::db()->query('INSERT INTO kolhoz_warehouse (id_user,id_plant,count) VALUES (3,1,3)');
        $this->assertSame(200, $this->get('?forum', false)['code']);
        $this->assertSame(430, (int)$this->user('t_mid')['rating']);
        $this->assertSame(0, (int)$this->dbValue('SELECT COALESCE(SUM(count),0) FROM kolhoz_warehouse WHERE id_user = 3'));
    }

    public function testGardenerDoesNotActivateMarfaIncome(): void
    {
        $now = time();
        $this->setUser('t_mid', ['gardener' => 2, 'garden_time' => $now + 3600, 'last_plant' => 5, 'conveyor' => 1]);
        self::db()->query("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator) VALUES (3,0,'1')");
        $this->dbExec('INSERT INTO kolhoz_petground (id_user,id_pet,level,time,time_money2,last_rf) VALUES (3,1,1,?,10800,?)', [$now + 3600, $now]);
        $this->assertSame(200, $this->get('?forum', false)['code']);
        $this->assertGreaterThanOrEqual(10800, (int)$this->dbValue('SELECT time_money2 FROM kolhoz_petground WHERE id_user = 3'));
        $this->assertSame(990, (int)$this->user('t_mid')['money']);
    }

    public function testMarfaIncomeAndCollectiveTax(): void
    {
        $now = time();
        $this->setUser('t_mid', ['workman' => 1, 'workman_time' => $now + 3600, 'conveyor' => 1]);
        self::db()->query('INSERT INTO kolhoz_collective_user (id_user,id_collective,status) VALUES (3,1,1)');
        self::db()->query('UPDATE kolhoz_collective SET money = 1000, nalog = 10 WHERE id = 1');
        $this->dbExec('INSERT INTO kolhoz_petground (id_user,id_pet,level,time,time_money2,last_rf) VALUES (3,1,1,?,14400,?)', [$now + 3600, $now]);
        $this->assertSame(200, $this->get('?forum', false)['code']);
        $this->assertSame(1216, (int)$this->user('t_mid')['money']);
        $this->assertSame(1024, (int)$this->dbValue('SELECT money FROM kolhoz_collective WHERE id = 1'));
    }
    public function testMarfaPreservesIncompleteIncomeAndCollectsOnlyOnce(): void
    {
        $now = time();
        $this->setUser('t_mid', ['workman' => 1, 'workman_time' => $now + 3600, 'conveyor' => 1]);
        $this->dbExec('INSERT INTO kolhoz_petground (id_user,id_pet,level,time,time_money2,last_rf) VALUES (3,1,1,?,14400,?),(3,1,1,?,10800,?)', [$now + 3600, $now, $now + 3600, $now]);
        $this->assertSame(200, $this->get('?forum', false)['code']);
        $this->assertSame(1240, (int)$this->user('t_mid')['money']);
        $this->assertGreaterThanOrEqual(10800, (int)$this->dbValue('SELECT MAX(time_money2) FROM kolhoz_petground WHERE id_user = 3'));
        $this->assertSame(200, $this->get('?forum', false)['code']);
        $this->assertSame(1240, (int)$this->user('t_mid')['money']);
    }

    public function testMarfaRollsBackIncomeWhenStateWriteFails(): void
    {
        $now = time();
        $this->setUser('t_mid', ['workman' => 1, 'workman_time' => $now + 3600, 'conveyor' => 1]);
        $this->dbExec('INSERT INTO kolhoz_petground (id_user,id_pet,level,time,time_money2,last_rf) VALUES (3,1,1,?,14400,?)', [$now + 3600, $now]);
        self::assertTrue(self::db()->query('ALTER TABLE kolhoz_user ADD CONSTRAINT reject_marfa_state CHECK (umoney = 0)'), self::db()->error);
        try {
            $this->get('?forum', false);
            $this->assertSame(1000, (int)$this->user('t_mid')['money']);
            $this->assertGreaterThanOrEqual(14400, (int)$this->dbValue('SELECT time_money2 FROM kolhoz_petground WHERE id_user = 3'));
        } finally {
            self::db()->query('ALTER TABLE kolhoz_user DROP CHECK reject_marfa_state');
        }
    }

    public function testMarfaDoesNotRewriteFortyIncompleteIncomes(): void
    {
        $now = time();
        $this->setUser('t_mid', ['workman' => 1, 'workman_time' => $now + 3600, 'conveyor' => 1]);
        for ($i = 0; $i < 40; ++$i) {
            $this->dbExec('INSERT INTO kolhoz_petground (id_user,id_pet,level,time,time_money2,last_rf) VALUES (3,1,1,?,10800,?)', [$now + 3600, $now]);
        }
        $queries = (new QueryCounter())->capture(fn() => $this->get('?forum', false));
        $this->assertNotEmpty($queries, 'general_log должен содержать запросы приложения');
        $writes = array_filter($queries, static fn(string $sql): bool => preg_match('/UPDATE `kolhoz_petground` SET `time_money`\s*=/i', $sql) === 1);
        $this->assertCount(0, $writes, 'Неполный доход не требует отдельной записи каждого загона');
        $this->assertGreaterThanOrEqual(10800, (int)$this->dbValue('SELECT MIN(time_money2) FROM kolhoz_petground WHERE id_user = 3'));
        $this->assertSame(1000, (int)$this->user('t_mid')['money']);
    }

    public function testPetAndTreeAccumulationStopsAtFeedingExpiry(): void
    {
        $now = time();
        foreach (['kolhoz_petground', 'kolhoz_treeground'] as $table) {
            self::db()->query("DELETE FROM `$table` WHERE id_user = 3");
            $this->dbExec("INSERT INTO `$table` (id_user,id_pet,level,time,time_money2,last_rf) VALUES (3,1,1,?,100,?),(3,1,1,?,200,?)", [$now - 300, $now - 600, $now - 900, $now - 600]);
        }
        $this->assertSame(200, $this->get('?mytreefarm', false)['code']);
        foreach (['kolhoz_petground', 'kolhoz_treeground'] as $table) {
            $values = array_column(self::db()->query("SELECT time_money2 FROM `$table` WHERE id_user = 3 AND id_pet != 0 ORDER BY id")->fetch_all(MYSQLI_NUM), 0);
            $this->assertSame([400, 200], array_map('intval', $values));
        }
    }

    public function testAccumulationKeepsConcurrentIncome(): void
    {
        $now = time();
        $this->dbExec('INSERT INTO kolhoz_petground (id_user,id_pet,level,time,time_money2,last_rf) VALUES (3,1,1,?,100,?)', [$now - 300, $now - 600]);
        $this->mutateDuringRequest('kolhoz_petground', 'UPDATE kolhoz_petground SET time_money2 = time_money2 + 1000 WHERE id_user = 3');
        $this->assertSame(1400, (int)$this->dbValue('SELECT time_money2 FROM kolhoz_petground WHERE id_user = 3'));
    }

    /** Изменяем баланс после загрузки снимка, пока запрос ждёт указанную блокировку. */
    private function mutateDuringRequest(string $table, string $mutation, ?string $expectedWait = null): void
    {
        $token = $this->csrfToken();
        if ($table === 'kolhoz_user') $this->setUser('t_mid', ['date_last' => time() - 61]);
        $db = self::db();
        $db->begin_transaction();
        $condition = match ($table) { 'kolhoz_collective' => 'id = 1', 'kolhoz_user' => 'id = 3', default => 'id_user = 3' };
        $db->query("SELECT id FROM `$table` WHERE $condition LIMIT 1 FOR UPDATE");
        $ch = curl_init(TEST_BASE . '/?forum&t=' . $token);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $this->jar(), CURLOPT_TIMEOUT => 20]);
        $multi = curl_multi_init();
        curl_multi_add_handle($multi, $ch);
        try {
            $waiting = false;
            $deadline = microtime(true) + 10;
            do {
                curl_multi_exec($multi, $running);
                $rows = $db->query('SHOW FULL PROCESSLIST');
                while ($row = $rows->fetch_assoc()) {
                    if (($expectedWait !== null && str_contains($row['Info'] ?? '', $expectedWait)) || ($expectedWait === null && (str_starts_with($row['Info'] ?? '', "UPDATE `$table`") || (str_contains($row['Info'] ?? '', "FROM `$table`") && str_contains($row['Info'] ?? '', 'FOR UPDATE'))))) {
                        $waiting = true;
                        break;
                    }
                }
                if (!$waiting) {
                    usleep(50000);
                }
            } while (!$waiting && $running && microtime(true) < $deadline);
            $this->assertTrue($waiting, 'Запрос не дождался блокировки объекта работника');
            $this->assertTrue($db->query($mutation));
            $db->commit();
            do {
                curl_multi_exec($multi, $running);
                if ($running) {
                    curl_multi_select($multi, 0.1);
                }
            } while ($running);
            $this->assertSame(200, curl_getinfo($ch, CURLINFO_HTTP_CODE));
        } finally {
            $db->rollback();
            curl_multi_remove_handle($multi, $ch);
        }
    }

    public function testGardenerKeepsConcurrentExperience(): void
    {
        $this->setUser('t_mid', ['gardener' => 1, 'garden_time' => time() + 3600]);
        $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,soil,time,time_water) VALUES (3,1,'1',?,0),(3,1,'1',?,0)", [time() + 3600, time() + 3600]);
        $this->mutateDuringRequest('kolhoz_user', 'UPDATE kolhoz_user SET rating = rating + 1000 WHERE id = 3', 'UPDATE `kolhoz_user` SET `time`');
        $this->assertSame(1110, (int)$this->user('t_mid')['rating']);
    }

    public function testTrofimKeepsConcurrentExperience(): void
    {
        $this->setUser('t_mid', ['trofim' => 1, 'trofim_time' => time() + 3600]);
        $this->dbExec("INSERT INTO kolhoz_ground_f (id_user,id_plant,soil,time,time_water) VALUES (3,1,'1',?,0),(3,1,'1',?,0)", [time() + 3600, time() + 3600]);
        $this->mutateDuringRequest('kolhoz_user', 'UPDATE kolhoz_user SET rating = rating + 1000 WHERE id = 3', 'UPDATE `kolhoz_user` SET `time`');
        $this->assertSame(1110, (int)$this->user('t_mid')['rating']);
    }

    public function testMarfaKeepsConcurrentExperienceWhenFoodRunsOut(): void
    {
        $now = time();
        $this->setUser('t_mid', ['workman' => 1, 'workman_time' => $now + 3600, 'fooder' => 1]);
        $this->dbExec('INSERT INTO kolhoz_petground (id_user,id_pet,level,time,last_rf) VALUES (3,1,1,?,?),(3,1,1,?,?)', [$now - 1, $now, $now - 1, $now]);
        self::db()->query('INSERT INTO kolhoz_warehouse (id_user,id_plant,count) VALUES (3,1,3)');
        $this->mutateDuringRequest('kolhoz_user', 'UPDATE kolhoz_user SET rating = rating + 1000 WHERE id = 3', 'UPDATE `kolhoz_user` SET `time`');
        $this->assertSame(1430, (int)$this->user('t_mid')['rating']);
    }

    public function testMarfaKeepsConcurrentMoney(): void
    {
        $now = time();
        $this->setUser('t_mid', ['workman' => 1, 'workman_time' => $now + 3600, 'conveyor' => 1]);
        $this->dbExec('INSERT INTO kolhoz_petground (id_user,id_pet,level,time,time_money2,last_rf) VALUES (3,1,1,?,14400,?)', [$now + 3600, $now]);
        $this->mutateDuringRequest('kolhoz_user', 'UPDATE kolhoz_user SET money = money + 1000 WHERE id = 3', 'UPDATE `kolhoz_user` SET `time`');
        $this->assertSame(2240, (int)$this->user('t_mid')['money']);
    }

    public function testMarfaKeepsConcurrentCollectiveTax(): void
    {
        $now = time();
        $this->setUser('t_mid', ['workman' => 1, 'workman_time' => $now + 3600, 'conveyor' => 1]);
        self::db()->query('INSERT INTO kolhoz_collective_user (id_user,id_collective,status) VALUES (3,1,1)');
        self::db()->query('UPDATE kolhoz_collective SET money = 1000, nalog = 10 WHERE id = 1');
        $this->dbExec('INSERT INTO kolhoz_petground (id_user,id_pet,level,time,time_money2,last_rf) VALUES (3,1,1,?,14400,?)', [$now + 3600, $now]);
        $this->mutateDuringRequest('kolhoz_collective', 'UPDATE kolhoz_collective SET money = money + 1000 WHERE id = 1');
        $this->assertSame(2024, (int)$this->dbValue('SELECT money FROM kolhoz_collective WHERE id = 1'));
        $this->assertSame(1216, (int)$this->user('t_mid')['money']);
    }

    public static function workerPurchases(): array
    {
        return [
            'садовник, семена' => ['gardener', 'kolhoz_ground', false],
            'садовник, удобрение' => ['gardener', 'kolhoz_ground', true],
            'Трофим, рыба' => ['trofim', 'kolhoz_ground_f', false],
            'Трофим, корм' => ['trofim', 'kolhoz_ground_f', true],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('workerPurchases')]
    public function testWorkerDoesNotBuyAfterConcurrentSpend(string $worker, string $table, bool $soil): void
    {
        $now = time();
        if ($worker === 'gardener') {
            $this->setUser('t_mid', ['gardener' => $soil ? 3 : 2, 'garden_time' => $now + 3600, 'last_plant' => 5, 'last_soil' => 1, 'money' => 10000]);
        } else {
            $this->setUser('t_mid', ['trofim' => 1, 'trofim_time' => $now + 3600, 'last_plant_f' => 1, 'last_soil_f' => 1, 'money' => 10000]);
        }
        if ($soil) {
            $this->dbExec("INSERT INTO `$table` (id_user,id_plant,soil,time,time_water,time_soil) VALUES (3,1,'0',?,?,0)", [$now + 3600, $now + 3600]);
        } else {
            self::db()->query("INSERT INTO `$table` (id_user,id_plant,cultivator) VALUES (3,0,'1')");
        }
        $this->mutateDuringRequest('kolhoz_user', 'UPDATE kolhoz_user SET money = 0 WHERE id = 3');
        $this->assertSame(0, (int)$this->user('t_mid')['money']);
        $field = $soil ? 'soil' : 'id_plant';
        $this->assertSame('0', (string)$this->dbValue("SELECT `$field` FROM `$table` WHERE id_user = 3 LIMIT 1"));
    }

    public static function workerActions(): array
    {
        return [
            'садовник, копка' => ['gardener', 'cultivate', 112],
            'садовник, посадка' => ['gardener', 'seat', 700],
            'садовник, удобрение' => ['gardener', 'soil', 120],
            'Трофим, копка' => ['trofim', 'cultivate', 110],
            'Трофим, посадка' => ['trofim', 'seat', 2100],
            'Трофим, корм' => ['trofim', 'soil', 120],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('workerActions')]
    public function testWorkerActionExperience(string $worker, string $action, int $expected): void
    {
        $now = time();
        $table = $worker === 'gardener' ? 'kolhoz_ground' : 'kolhoz_ground_f';
        if ($worker === 'gardener') {
            $this->setUser('t_mid', ['gardener' => $action === 'soil' ? 3 : 2, 'garden_time' => $now + 3600, 'last_plant' => $action === 'seat' ? 5 : 0, 'last_soil' => $action === 'soil' ? 1 : 0, 'cultivator' => 1, 'money' => 10000]);
        } else {
            $this->setUser('t_mid', ['trofim' => 1, 'trofim_time' => $now + 3600, 'last_plant_f' => $action === 'seat' ? 1 : 0, 'last_soil_f' => $action === 'soil' ? 1 : 0, 'cultivator' => 1, 'money' => 10000]);
        }
        if ($action === 'soil') {
            $this->dbExec("INSERT INTO `$table` (id_user,id_plant,soil,time,time_water,time_soil) VALUES (3,1,'0',?,?,0),(3,1,'0',?,?,0)", [$now + 3600, $now + 3600, $now + 3600, $now + 3600]);
        } else {
            $cultivated = $action === 'seat' ? 1 : 0;
            $this->dbExec("INSERT INTO `$table` (id_user,id_plant,cultivator) VALUES (3,0,?),(3,0,?)", [$cultivated, $cultivated]);
        }
        $this->assertSame(200, $this->get('?forum', false)['code']);
        $user = $this->user('t_mid');
        $this->assertSame($expected, (int)$user['rating']);
        $money = match ($action) {
            'cultivate' => 10000,
            'seat' => $worker === 'gardener' ? 9980 : 8500,
            'soil' => $worker === 'gardener' ? 9998 : 9900,
        };
        $this->assertSame($money, (int)$user['money']);
        $field = match ($action) { 'cultivate' => 'cultivator', 'seat' => 'id_plant', 'soil' => 'soil' };
        $value = $action === 'seat' && $worker === 'gardener' ? 5 : 1;
        $this->assertSame(2, (int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE id_user = 3 AND `$field` = ?", [$value]));
    }

}
