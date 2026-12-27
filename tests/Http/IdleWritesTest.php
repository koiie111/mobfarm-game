<?php

final class IdleWritesTest extends HttpTestCase
{
    public function testRecentIdleForumRequestHasNoWrites(): void
    {
        self::resetDb();
        $now = time();
        $this->setUser('t_mid', [
            'gardener' => 0, 'garden_time' => 0, 'trofim' => 0, 'trofim_time' => 0,
            'workman' => 0, 'workman_time' => 0, 'date_last' => $now, 'arena2' => 100,
            'arena2max' => 100, 'expdouble' => 'Mon',
        ]);
        self::db()->query('DELETE FROM kolhoz_petground WHERE id_user = 3');
        $this->loginAs('t_mid');
        $this->setUser('t_mid', ['date_last' => time()]);
        $queries = (new QueryCounter())->capture(fn() => $this->get('?forum', false));
        self::assertNotEmpty($queries, 'general_log должен содержать запросы приложения');
        $writes = array_values(array_filter($queries, static fn(string $sql): bool => (bool)preg_match('/^\s*(UPDATE|DELETE|INSERT|REPLACE)\b/i', $sql)));
        self::assertSame([], $writes, implode("\n", $writes));
    }
    public function testPresenceIsThrottledAndCountsElapsedTimeOnce(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['gardener' => 0, 'garden_time' => 0, 'trofim' => 0, 'trofim_time' => 0, 'workman' => 0, 'workman_time' => 0]);
        $this->loginAs('t_mid');
        $recent = time() - 30;
        $this->setUser('t_mid', ['date_last' => $recent, 'time' => 100]);
        $this->get('?forum', false);
        self::assertSame($recent, (int)$this->user('t_mid')['date_last']);
        self::assertSame(100, (int)$this->user('t_mid')['time']);
        $old = time() - 70;
        $this->setUser('t_mid', ['date_last' => $old, 'time' => 100]);
        $this->get('?forum', false);
        $updated = $this->user('t_mid');
        self::assertGreaterThanOrEqual($old + 60, (int)$updated['date_last']);
        self::assertSame(100 + (int)$updated['date_last'] - $old, (int)$updated['time']);
        $this->get('?forum', false);
        self::assertSame((int)$updated['date_last'], (int)$this->user('t_mid')['date_last']);
        self::assertSame((int)$updated['time'], (int)$this->user('t_mid')['time']);
        $this->setUser('t_mid', ['date_last' => time() - 130, 'time' => 100]);
        $this->get('?forum', false);
        self::assertSame(100, (int)$this->user('t_mid')['time']);
    }

    public function testExpiredWorkersAreCleared(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['gardener' => 0, 'garden_time' => 0, 'trofim' => 0, 'trofim_time' => 0, 'workman' => 0, 'workman_time' => 0]);
        $this->loginAs('t_mid');
        $this->setUser('t_mid', ['gardener' => 2, 'garden_time' => 1, 'trofim' => 1, 'trofim_time' => 1, 'workman' => 1, 'workman_time' => 1]);
        $this->get('?forum', false);
        $user = $this->user('t_mid');
        foreach (['gardener', 'garden_time', 'trofim', 'trofim_time', 'workman', 'workman_time'] as $field) self::assertSame(0, (int)$user[$field], $field);
    }

    public function testEmptyStockCleanupDoesNotTouchAnotherPlayer(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['gardener' => 0, 'garden_time' => 0, 'trofim' => 0, 'trofim_time' => 0, 'workman' => 0, 'workman_time' => 0]);
        $this->loginAs('t_mid');
        self::db()->query("INSERT INTO kolhoz_warehouse (id_user,id_plant,`count`,arena,fish) VALUES (3,1,0,'0','0'),(4,1,0,'0','0')");
        $this->get('?forum', false);
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user = 3 AND `count` = 0'));
        self::assertGreaterThanOrEqual(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user = 4 AND `count` = 0'));
    }

    public function testConcurrentRenewalIsNotClearedByExpiredSnapshot(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['gardener' => 0, 'garden_time' => 0, 'trofim' => 0, 'trofim_time' => 0, 'workman' => 0, 'workman_time' => 0]);
        self::db()->query('DELETE FROM kolhoz_petground WHERE id_user = 3');
        $this->loginAs('t_mid');
        foreach (['gardener' => 'garden_time', 'trofim' => 'trofim_time', 'workman' => 'workman_time'] as $role => $expiry) {
            $this->setUser('t_mid', [$role => 1, $expiry => 1, 'date_last' => time() - 61]);
            $db = self::db(); $db->begin_transaction();
            $db->query('SELECT id FROM kolhoz_user WHERE id=3 FOR UPDATE');
            $ch = curl_init(TEST_BASE . '/?forum');
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $this->jar(), CURLOPT_TIMEOUT => 20]);
            $multi = curl_multi_init(); curl_multi_add_handle($multi, $ch);
            try {
                $waiting = false; $deadline = microtime(true) + 10;
                do {
                    curl_multi_exec($multi, $running);
                    $rows = $db->query('SHOW FULL PROCESSLIST');
                    while ($row = $rows->fetch_assoc()) {
                        if (str_contains($row['Info'] ?? '', 'UPDATE `kolhoz_user` SET `time`')) { $waiting = true; break; }
                    }
                    if (!$waiting) usleep(50000);
                } while (!$waiting && $running && microtime(true) < $deadline);
                self::assertTrue($waiting, 'Запрос должен ждать блокировку игрока');
                $newExpiry = time() + 3600;
                $db->query("UPDATE kolhoz_user SET `$role` = '1', `$expiry` = '$newExpiry' WHERE id = 3");
                $db->commit();
                do { curl_multi_exec($multi, $running); if ($running) curl_multi_select($multi, 0.1); } while ($running);
                self::assertSame(200, curl_getinfo($ch, CURLINFO_HTTP_CODE));
                $user = $this->user('t_mid');
                self::assertSame(1, (int)$user[$role]);
                self::assertSame($newExpiry, (int)$user[$expiry]);
            } finally {
                $db->rollback(); curl_multi_remove_handle($multi, $ch); unset($ch); curl_multi_close($multi);
            }
            $this->setUser('t_mid', [$role => 0, $expiry => 0]);
        }
    }
}
