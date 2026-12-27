<?php
require_once __DIR__ . '/HttpTestCase.php';

final class HelicopterRentTransactionTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['gardener' => 0, 'garden_time' => 0, 'time_shmel' => 0, 'time_yastreb' => 0, 'time_drakon' => 0]);
        self::db()->query("INSERT INTO kolhoz_collective_heli SET id = 1, id_collective = 1, id_user = 3, heli = '1', gaz = 100");
        $this->loginAs('t_mid');
    }

    private function state(): array
    {
        return [
            (int)$this->dbValue('SELECT gaz FROM kolhoz_collective_heli WHERE id = 1'),
            (int)$this->dbValue('SELECT time_shmel FROM kolhoz_user WHERE id = 3'),
            (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_ahlist WHERE id_user = 3'),
        ];
    }

    private function rentalUrl(): string
    {
        $page = $this->get('?collective=1&hangar')['body'];
        self::assertMatchesRegularExpression('/arend=1&page=1&t=[a-f0-9]{64}&once=([a-f0-9]{64})/', $page);
        preg_match('/arend=1&page=1&t=[a-f0-9]{64}&once=([a-f0-9]{64})/', $page, $match);
        return '?collective=1&hangar&arend=1&once=' . $match[1] . '&t=' . $this->csrfToken();
    }

    public function testRepeatDoesNotConsumeFuelOrAddTimeAgain(): void
    {
        $url = $this->rentalUrl();
        self::assertSame(200, $this->get($url)['code']);
        $first = $this->state();
        self::assertSame(90, $first[0]);
        self::assertSame(1, $first[2]);
        self::assertSame(409, $this->get($url, false)['code']);
        self::assertSame($first, $this->state());
    }

    public static function models(): array
    {
        return [[1, 10, ['time_shmel']], [2, 10, ['time_yastreb']],
            [3, 10, ['time_drakon']], [4, 25, ['time_shmel', 'time_yastreb', 'time_drakon']]];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('models')]
    public function testEachModelConsumesItsFuelAndUpdatesOnlyItsTimers(int $model, int $fuel, array $timers): void
    {
        $this->dbExec('UPDATE kolhoz_collective_heli SET heli=? WHERE id=1', [$model]);
        $url=$this->rentalUrl();
        $before=time();
        self::assertSame(200, $this->get($url)['code']);
        $after=time();
        self::assertSame(100-$fuel, $this->state()[0]);
        $user=$this->user('t_mid');
        foreach (['time_shmel', 'time_yastreb', 'time_drakon'] as $column) {
            if (in_array($column, $timers, true)) {
                self::assertGreaterThanOrEqual($before+3600, (int)$user[$column]);
                self::assertLessThanOrEqual($after+3600, (int)$user[$column]);
            } else self::assertSame(0, (int)$user[$column]);
        }
    }

    public function testArraySelectorDoesNotSpendFuelOrConsumeToken(): void
    {
        $url=$this->rentalUrl();
        $before=$this->state();
        self::assertSame(400, $this->get(str_replace('arend=1', 'arend[]=1', $url), false)['code']);
        self::assertSame($before, $this->state());
        self::assertSame(200, $this->get($url)['code']);
    }

    public function testConsumedNonceRejectsReplayAfterTimerExpires(): void
    {
        $url = $this->rentalUrl();
        self::assertSame(200, $this->get($url)['code']);
        self::db()->query('UPDATE kolhoz_collective_ahlist SET time = 0 WHERE id_user = 3');
        $before = $this->state();
        self::assertSame(409, $this->get($url, false)['code']);
        self::assertSame($before, $this->state());
    }

    public function testCombinedActionsStopBeforeRefuelingOrBuyingPlace(): void
    {
        $this->dbExec("UPDATE kolhoz_collective_user SET status='1' WHERE id_user=3 AND id_collective=1");
        $this->dbExec('UPDATE kolhoz_collective SET money=2000000 WHERE id=1');
        $url=$this->rentalUrl();
        $before=$this->state();
        $cash=$this->dbValue('SELECT money FROM kolhoz_collective WHERE id=1');
        $places=$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_heli WHERE id_collective=1');
        foreach (['&gaz=1&ok', '&buy_place&ok'] as $extra) {
            self::assertSame(400, $this->get($url.$extra, false)['code']);
            self::assertSame($before, $this->state());
            self::assertSame($cash, $this->dbValue('SELECT money FROM kolhoz_collective WHERE id=1'));
            self::assertSame($places, $this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_heli WHERE id_collective=1'));
        }
        self::assertSame(200, $this->get($url)['code']);
        self::assertSame(90, $this->state()[0]);
    }

    public function testFailureAtEveryWriteRollsBack(): void
    {
        foreach (['kolhoz_collective_ahlist' => 'INSERT', 'kolhoz_user' => 'UPDATE', 'kolhoz_collective_heli' => 'UPDATE'] as $table => $operation) {
            $trigger = 'test_heli_rent_failure';
            $body = $table === 'kolhoz_user'
                ? "BEGIN IF NEW.time_shmel <> OLD.time_shmel THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'synthetic failure'; END IF; END"
                : "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'synthetic failure'";
            self::db()->query("CREATE TRIGGER `$trigger` BEFORE $operation ON `$table` FOR EACH ROW $body");
            try {
                $before = $this->state();
                $url=$this->rentalUrl();
                parse_str(parse_url($url, PHP_URL_QUERY), $query);
                self::assertSame(500, $this->get($url, false)['code']);
                self::assertSame($before, $this->state(), $table);
                self::assertSame('0', (string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)', [hash('sha256', $query['once'])]));
            } finally {
                self::db()->query("DROP TRIGGER IF EXISTS `$trigger`");
            }
        }
        self::assertSame(200, $this->get($url)['code']);
        self::assertSame(90, $this->state()[0]);
    }
    public function testConcurrentCallsSerializeOnPlayer(): void
    {
        $prefix = tempnam(sys_get_temp_dir(), 'heli-race-');
        self::assertIsString($prefix);
        unlink($prefix);
        $marker = $prefix . '.locked';
        $release = $prefix . '.release';
        $script = __DIR__ . '/../Support/helicopter/rent_worker.php';
        $now = time();
        $environment = array_merge(getenv(), ['DB_NAME' => 'kolhoz_test', 'HELICOPTER_RACE_TEST' => '1']);
        $start = static function (string $mark, string $unlock) use ($script, $now, $environment): array {
            $process = proc_open([PHP_BINARY, $script, $mark, $unlock, (string)$now],
                [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $environment);
            self::assertIsResource($process);
            return [$process, $pipes];
        };
        $first = $start($marker, $release);
        $second = null;
        try {
            $until = microtime(true) + 8;
            while (!is_file($marker) && microtime(true) < $until) usleep(10000);
            self::assertFileExists($marker);
            $second = $start('-', '-');
            usleep(150000);
            self::assertTrue(proc_get_status($second[0])['running']);
            file_put_contents($release, 'go');
            $output = [];
            foreach ([$first, $second] as [$process, $pipes]) {
                $output[] = stream_get_contents($pipes[1]);
                $error = stream_get_contents($pipes[2]);
                fclose($pipes[1]); fclose($pipes[2]);
                self::assertSame(0, proc_close($process), $error);
            }
            self::assertSame(['1', '0'], $output);
            self::assertSame(90, $this->state()[0]);
            self::assertSame(1, $this->state()[2]);
        } finally {
            file_put_contents($release, 'go');
            if (is_file($marker)) unlink($marker);
            if (is_file($release)) unlink($release);
        }
    }

}
