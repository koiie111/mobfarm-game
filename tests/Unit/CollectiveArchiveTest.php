<?php

use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../../inc/lib/collective_archive.php';

final class CollectiveArchiveTest extends TestCase
{
    private mysqli $db;
    private string $schema;
    private int $previousReportMode;
    private const NOW = 1800000000;

    protected function setUp(): void
    {
        if (getenv('MIGRATION_NUMERIC_TEST_ISOLATED') !== '1') self::markTestSkipped('Нужен изолированный тестовый MySQL.');
        $this->previousReportMode = (new mysqli_driver())->report_mode;
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $this->schema = 'kolhoz_test_numeric_' . bin2hex(random_bytes(4));
        $this->db->query("CREATE DATABASE `{$this->schema}`");
        $this->db->select_db($this->schema);
        $this->db->query('CREATE TABLE kolhoz_collective_rating (id INT AUTO_INCREMENT PRIMARY KEY,id_user INT NULL,id_collective INT NULL,time INT NULL,`count` BIGINT NULL) ENGINE=InnoDB');
        $this->db->query("CREATE TABLE kolhoz_collective_cash (id INT AUTO_INCREMENT PRIMARY KEY,id_user INT NULL,id_collective INT NULL,time INT NULL,`count` BIGINT NULL,type ENUM('rubies','money') NULL) ENGINE=InnoDB");
        $this->db->query('CREATE TABLE kolhoz_collective (id INT PRIMARY KEY, rating_gos BIGINT DEFAULT 0, tehnika INT DEFAULT 0) ENGINE=InnoDB');
        $this->db->query('CREATE TABLE kolhoz_user (id INT PRIMARY KEY, tehnika INT DEFAULT 0) ENGINE=InnoDB');
        $this->db->query('CREATE TABLE kolhoz_collective_user (id INT PRIMARY KEY,id_user INT,id_collective INT,money BIGINT DEFAULT 0,rubies BIGINT DEFAULT 0,rubies_week BIGINT DEFAULT 0,rating BIGINT DEFAULT 0,rating_week BIGINT DEFAULT 0,rating_gos BIGINT DEFAULT 0,tehnika INT DEFAULT 0,KEY id_collective(id_collective)) ENGINE=InnoDB');
        $this->db->query('CREATE TABLE kolhoz_collective_heli (id_collective INT, heli INT, time INT) ENGINE=InnoDB');
        $this->db->query("CREATE TABLE kolhoz_collective_gos (id INT PRIMARY KEY, active ENUM('0','1')) ENGINE=InnoDB");
        $this->db->query("INSERT INTO kolhoz_collective_gos VALUES (1,'1')");
        $this->db->query('CREATE TABLE kolhoz_collective_rating_gos (id_user INT,id_collective INT,`count` BIGINT) ENGINE=InnoDB');
        $this->db->query('INSERT INTO kolhoz_collective (id) VALUES (4)');
        $this->db->query('INSERT INTO kolhoz_user (id) VALUES (3)');
        $this->db->query('INSERT INTO kolhoz_collective_user (id,id_user,id_collective) VALUES (1,3,4)');
        $migration = require __DIR__ . '/../../migrations/0019_collective_archive.php';
        $migration($this->db);
        $migration($this->db);
    }

    protected function tearDown(): void
    {
        if (isset($this->db)) {
            if (isset($this->schema)) $this->db->query("DROP DATABASE `{$this->schema}`");
            $this->db->close();
        }
        if (isset($this->previousReportMode)) mysqli_report($this->previousReportMode);
    }

    public function testSumsRetentionAndRepeatedCompaction(): void
    {
        $old = self::NOW - 100 * 86400;
        $recent = self::NOW - 86400;
        $boundary = self::NOW - 90 * 86400;
        $this->db->query("INSERT INTO kolhoz_collective_rating (id_user,id_collective,time,`count`) VALUES (3,4,$old,10),(3,4,$old,20),(3,4,$recent,7),(3,4,$boundary,5),(3,4,NULL,8),(NULL,4,$old,9)");
        $this->db->query("INSERT INTO kolhoz_collective_cash (id_user,id_collective,time,`count`,type) VALUES (3,4,$old,25,'rubies'),(3,4,$recent,2,'rubies'),(3,4,$old,6,'money')");
        self::assertSame(['rating'=>2, 'cash'=>2], compact_collective_history($this->db, self::NOW));
        self::assertSame(['rating'=>0, 'cash'=>0], compact_collective_history($this->db, self::NOW));
        self::assertSame('30', $this->db->query('SELECT `count` FROM kolhoz_collective_rating_day')->fetch_row()[0]);
        self::assertSame('50', $this->db->query('SELECT (SELECT SUM(`count`) FROM kolhoz_collective_rating WHERE id_user=3 AND id_collective=4)+(SELECT SUM(`count`) FROM kolhoz_collective_rating_day WHERE id_user=3 AND id_collective=4)')->fetch_row()[0]);
        self::assertSame('7', $this->db->query('SELECT SUM(`count`) FROM kolhoz_collective_rating WHERE id_user=3 AND id_collective=4 AND time > ' . (self::NOW-7*86400))->fetch_row()[0]);
        self::assertSame(4, (int)$this->db->query('SELECT COUNT(*) FROM kolhoz_collective_rating')->fetch_row()[0]);
        self::assertSame('25', $this->db->query("SELECT `count` FROM kolhoz_collective_cash_day WHERE type='rubies'")->fetch_row()[0]);
    }

    public function testScheduledCommandPreservesReaderAndHonoursFlock(): void
    {
        $now = time();
        $old = $now - 100 * 86400;
        $recent = $now - 86400;
        $boundary = $now - 90 * 86400 + 120;
        $this->db->query("INSERT INTO kolhoz_collective_rating (id_user,id_collective,time,`count`) VALUES (3,4,$old,10),(3,4,$recent,7),(3,4,$boundary,3)");
        $this->db->query("INSERT INTO kolhoz_collective_cash (id_user,id_collective,time,`count`,type) VALUES (3,4,$old,25,'rubies'),(3,4,$recent,2,'rubies'),(3,4,$old,6,'money')");
        $base = sys_get_temp_dir() . '/db06-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($base, 0700));
        $config = $base . '/env';
        $lock = $base . '/lock';
        $values = ['DB_HOST' => TEST_DB_HOST, 'DB_USER' => TEST_DB_USER, 'DB_PASSWORD' => TEST_DB_PASSWORD,
            'DB_NAME' => $this->schema, 'DB06_LOCK_FILE' => $lock];
        $content = '';
        foreach ($values as $key => $value) $content .= $key . '=' . escapeshellarg($value) . "\n";
        file_put_contents($config, $content);
        chmod($config, 0600);
        $run = static function (array $command): array {
            $process = proc_open($command, [1=>['pipe','w'],2=>['pipe','w']], $pipes);
            self::assertIsResource($process);
            $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
            fclose($pipes[1]); fclose($pipes[2]);
            return [proc_close($process), $out, $err];
        };
        $reader = [PHP_BINARY, __DIR__ . '/../Support/count_cash_archive.php', $this->schema, (string)$now];
        $runner = [__DIR__ . '/../../ops/run-collective-archive.sh', $config];
        try {
            [$status, $before] = $run($reader);
            self::assertSame(0, $status);
            $held = fopen($lock, 'c');
            self::assertIsResource($held);
            self::assertTrue(flock($held, LOCK_EX | LOCK_NB));
            [$status] = $run($runner);
            self::assertSame(75, $status);
            self::assertSame('3', $this->db->query('SELECT COUNT(*) FROM kolhoz_collective_rating')->fetch_row()[0]);
            flock($held, LOCK_UN);
            fclose($held);
            [$status, $out, $err] = $run($runner);
            self::assertSame(0, $status, $err);
            self::assertStringContainsString('rating=1, cash=2', $out);
            self::assertSame('2', $this->db->query('SELECT COUNT(*) FROM kolhoz_collective_rating')->fetch_row()[0]);
            [$status, $after] = $run($reader);
            self::assertSame(0, $status);
            self::assertSame($before, $after);
            self::assertSame(['money'=>'6','rubies'=>'27','rubies_week'=>'2','rating'=>'20','rating_week'=>'7'], json_decode($after, true, 512, JSON_THROW_ON_ERROR));
            [$status, $out] = $run($runner);
            self::assertSame(0, $status);
            self::assertStringContainsString('rating=0, cash=0', $out);
            // Ошибки соединения не должны раскрывать текст исключения или входные данные.
            file_put_contents($config, $content . "DB_HOST='unknown-db06.invalid'\n");
            [$status, $out, $err] = $run($runner);
            self::assertSame(1, $status);
            self::assertStringNotContainsString('unknown-db06.invalid', $err);
            self::assertStringContainsString('DB-06:', $err);
        } finally {
            if (isset($held) && is_resource($held)) fclose($held);
            if (is_file($config)) unlink($config);
            if (is_file($lock)) unlink($lock);
            rmdir($base);
        }
    }

    public function testLargeBacklogMovesInBoundedBatches(): void
    {
        $old = self::NOW - 100 * 86400;
        $this->db->query('SET SESSION cte_max_recursion_depth=11000');
        $this->db->query("INSERT INTO kolhoz_collective_rating (id_user,id_collective,time,`count`) WITH RECURSIVE seq(n) AS (SELECT 1 UNION ALL SELECT n+1 FROM seq WHERE n<10001) SELECT 3,4,$old,1 FROM seq");
        self::assertSame(10000, compact_collective_history($this->db, self::NOW)['rating']);
        self::assertSame(1, (int)$this->db->query('SELECT COUNT(*) FROM kolhoz_collective_rating')->fetch_row()[0]);
        self::assertSame(1, compact_collective_history($this->db, self::NOW)['rating']);
        self::assertSame('10001', $this->db->query('SELECT `count` FROM kolhoz_collective_rating_day')->fetch_row()[0]);
    }

    public function testActualReaderPreservesAllTimeAndSlidingWeek(): void
    {
        $old = self::NOW - 100 * 86400;
        $recent = self::NOW - 86400;
        $boundary = self::NOW - 7 * 86400;
        $this->db->query("INSERT INTO kolhoz_collective_rating (id_user,id_collective,time,`count`) VALUES (3,4,$old,10),(3,4,$recent,7),(3,4,$boundary,3)");
        $this->db->query("INSERT INTO kolhoz_collective_cash (id_user,id_collective,time,`count`,type) VALUES (3,4,$old,25,'rubies'),(3,4,$recent,2,'rubies'),(3,4,$old,6,'money')");
        $runReader = function (): array {
            $output = [];
            exec('php ' . escapeshellarg(__DIR__ . '/../Support/count_cash_archive.php') . ' ' . escapeshellarg($this->schema), $output, $exit);
            self::assertSame(0, $exit);
            return json_decode(implode("\n", $output), true, 512, JSON_THROW_ON_ERROR);
        };
        $before = $runReader();
        compact_collective_history($this->db, self::NOW);
        $after = $runReader();
        self::assertSame($before, $after);
        self::assertSame(['money'=>'6','rubies'=>'27','rubies_week'=>'2','rating'=>'20','rating_week'=>'7'], $after);
    }

    public function testOverflowInSumCannotOverwriteStoredTotal(): void
    {
        $this->db->query('ALTER TABLE kolhoz_collective_rating MODIFY `count` DECIMAL(65,6) NOT NULL');
        $this->db->query('UPDATE kolhoz_collective_user SET `rating`=42 WHERE `id`=1');
        $maximum = str_repeat('9', 59) . '.999999';
        $stmt = $this->db->prepare('INSERT INTO kolhoz_collective_rating (id_user,id_collective,time,`count`) VALUES (3,4,?,?),(3,4,?,?)');
        $time = self::NOW - 86400;
        $stmt->bind_param('isis', $time, $maximum, $time, $maximum);
        $stmt->execute(); $stmt->close();
        $worker=__DIR__ . '/../Support/collective_recalculate_worker.php';
        $process=proc_open([PHP_BINARY,$worker,$this->schema,'recalculate'],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($process);
        $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
        $status=proc_close($process);
        self::assertNotSame(0,$status,'Слишком большая сумма должна привести к отказу');
        self::assertSame('42',$this->db->query('SELECT `rating` FROM kolhoz_collective_user WHERE id=1')->fetch_row()[0]);
    }

    public function testRecalculationSerializesArchiveAndGosWriter(): void
    {
        $this->db->query("INSERT INTO kolhoz_collective_rating (id_user,id_collective,time,`count`) VALUES (3,4,1790000000,10)");
        $this->db->query('INSERT INTO kolhoz_collective_rating_gos (id_user,id_collective,`count`) VALUES (3,4,7)');
        $ready = 'test-recalc:' . $this->schema;
        $this->db->query("CREATE TRIGGER slow_recalculate BEFORE UPDATE ON kolhoz_collective_user FOR EACH ROW SET @recalc_wait=GET_LOCK('$ready',0)+SLEEP(2)");
        $worker = __DIR__ . '/../Support/collective_recalculate_worker.php';
        $recalc = proc_open([PHP_BINARY, $worker, $this->schema, 'recalculate'], [1=>['pipe','w'],2=>['pipe','w']], $recalcPipes);
        self::assertIsResource($recalc);
        $gos = null;
        try {
            $found = false;
            for ($i=0; $i<100; $i++) {
                if ((int)$this->db->query("SELECT IS_USED_LOCK('$ready') IS NOT NULL")->fetch_row()[0] === 1) { $found=true; break; }
                usleep(20000);
            }
            self::assertTrue($found, 'Пересчёт не достиг обновления участника');
            try { compact_collective_history($this->db, self::NOW); self::fail('Архиватор должен увидеть занятую блокировку'); }
            catch (RuntimeException $e) { self::assertStringContainsString('архивирование уже выполняется', $e->getMessage()); }
            $gos = proc_open([PHP_BINARY, $worker, $this->schema, 'gos'], [1=>['pipe','w'],2=>['pipe','w']], $gosPipes);
            self::assertIsResource($gos);
            usleep(100000);
            self::assertTrue(proc_get_status($gos)['running']);
            foreach ([[$recalc,$recalcPipes],[$gos,$gosPipes]] as [$process,$pipes]) {
                $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]);
                fclose($pipes[1]); fclose($pipes[2]);
                self::assertSame(0, proc_close($process), $err);
                self::assertSame('1', $out);
            }
            $gos = null;
            self::assertSame('12', $this->db->query('SELECT SUM(`count`) FROM kolhoz_collective_rating_gos WHERE id_user=3')->fetch_row()[0]);
            $command = [PHP_BINARY, $worker, $this->schema, 'recalculate'];
            $second=proc_open($command,[1=>['pipe','w'],2=>['pipe','w']],$pipes);
            self::assertIsResource($second);
            $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
            self::assertSame(0,proc_close($second),$err); self::assertSame('1',$out);
            self::assertSame('12', $this->db->query('SELECT rating_gos FROM kolhoz_collective_user WHERE id=1')->fetch_row()[0]);
        } finally {
            if (is_resource($gos)) proc_terminate($gos);
            $this->db->query('DROP TRIGGER IF EXISTS slow_recalculate');
        }
    }

    public function testRoundEndWaitsEvenForCollectiveBelowPrizeThreshold(): void
    {
        $this->db->query('INSERT INTO kolhoz_collective_rating_gos (id_user,id_collective,`count`) VALUES (3,4,7)');
        $ready='test-finish:' . $this->schema;
        $this->db->query("CREATE TRIGGER slow_finish_recalc BEFORE UPDATE ON kolhoz_collective_user FOR EACH ROW SET @finish_wait=GET_LOCK('$ready',0)+SLEEP(2)");
        $worker=__DIR__ . '/../Support/collective_recalculate_worker.php';
        $recalc=proc_open([PHP_BINARY,$worker,$this->schema,'recalculate'],[1=>['pipe','w'],2=>['pipe','w']],$recalcPipes);
        self::assertIsResource($recalc);
        $finish=null;
        try {
            $found=false;
            for ($i=0;$i<100;$i++) {
                if ((int)$this->db->query("SELECT IS_USED_LOCK('$ready') IS NOT NULL")->fetch_row()[0]===1) { $found=true; break; }
                usleep(20000);
            }
            self::assertTrue($found);
            $finish=proc_open([PHP_BINARY,$worker,$this->schema,'finish'],[1=>['pipe','w'],2=>['pipe','w']],$finishPipes);
            self::assertIsResource($finish);
            usleep(100000); self::assertTrue(proc_get_status($finish)['running']);
            foreach ([[$recalc,$recalcPipes],[$finish,$finishPipes]] as [$process,$pipes]) {
                $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
                self::assertSame(0,proc_close($process),$err); self::assertSame('1',$out);
            }
            $finish=null;
            self::assertSame('0',$this->db->query('SELECT COUNT(*) FROM kolhoz_collective_rating_gos')->fetch_row()[0]);
            $p=proc_open([PHP_BINARY,$worker,$this->schema,'recalculate'],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
            self::assertIsResource($p); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
            self::assertSame(0,proc_close($p),$err); self::assertSame('1',$out);
            self::assertSame('0',$this->db->query('SELECT rating_gos FROM kolhoz_collective_user WHERE id=1')->fetch_row()[0]);
        } finally {
            if (is_resource($finish)) proc_terminate($finish);
            $this->db->query('DROP TRIGGER IF EXISTS slow_finish_recalc');
        }
    }

    public function testLegacyJoinWaitsForMembershipRange(): void
    {
        $this->db->query('INSERT INTO kolhoz_user (id) VALUES (5)');
        $this->db->query("INSERT INTO kolhoz_collective_rating (id_user,id_collective,time,`count`) VALUES (3,4,1790000000,10)");
        $ready = 'test-range:' . $this->schema;
        $this->db->query("CREATE TRIGGER slow_range BEFORE UPDATE ON kolhoz_collective_user FOR EACH ROW SET @range_wait=GET_LOCK('$ready',0)+SLEEP(2)");
        $worker=__DIR__ . '/../Support/collective_recalculate_worker.php';
        $recalc=proc_open([PHP_BINARY,$worker,$this->schema,'recalculate'],[1=>['pipe','w'],2=>['pipe','w']],$recalcPipes);
        self::assertIsResource($recalc);
        $join = null;
        try {
            $found=false;
            for ($i=0;$i<100;$i++) {
                if ((int)$this->db->query("SELECT IS_USED_LOCK('$ready') IS NOT NULL")->fetch_row()[0]===1) { $found=true; break; }
                usleep(20000);
            }
            self::assertTrue($found);
            $join=proc_open([PHP_BINARY,$worker,$this->schema,'join'],[1=>['pipe','w'],2=>['pipe','w']],$joinPipes);
            self::assertIsResource($join);
            usleep(100000);
            self::assertTrue(proc_get_status($join)['running']);
            foreach ([[$recalc,$recalcPipes],[$join,$joinPipes]] as [$process,$pipes]) {
                $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
                self::assertSame(0,proc_close($process),$err); self::assertSame('1',$out);
            }
            $join=null;
            self::assertSame('1',$this->db->query('SELECT COUNT(*) FROM kolhoz_collective_user WHERE id_user=5')->fetch_row()[0]);
        } finally {
            if (is_resource($join)) proc_terminate($join);
            $this->db->query('DROP TRIGGER IF EXISTS slow_range');
        }
    }

    public function testConcurrentBackdatedInsertIsNotDeletedOrDoubleCounted(): void
    {
        $old = self::NOW - 100 * 86400;
        $this->db->query("INSERT INTO kolhoz_collective_rating (id_user,id_collective,time,`count`) VALUES (3,4,$old,10)");
        $ready = 'test-ready:' . $this->schema;
        $this->db->query("CREATE TRIGGER slow_archive BEFORE INSERT ON kolhoz_collective_rating_day FOR EACH ROW SET @archive_wait=GET_LOCK('$ready',0)+SLEEP(2)");
        $command = ['php', __DIR__ . '/../Support/collective_archive_worker.php', $this->schema];
        $process = proc_open($command, [1=>['pipe','w'], 2=>['pipe','w']], $pipes);
        self::assertIsResource($process);
        $lock = $ready;
        $found = false;
        for ($i=0; $i<100; $i++) {
            if ($this->db->execute_query('SELECT IS_USED_LOCK(?)', [$lock])->fetch_row()[0] !== null) { $found = true; break; }
            usleep(20000);
        }
        self::assertTrue($found, 'Worker did not reach the archive insert');
        $this->db->query("INSERT INTO kolhoz_collective_rating (id_user,id_collective,time,`count`) VALUES (3,4,$old,7)");
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0, proc_close($process), $stderr);
        self::assertSame(['rating'=>1,'cash'=>0], json_decode($stdout, true, 512, JSON_THROW_ON_ERROR));
        self::assertSame('10', $this->db->query('SELECT `count` FROM kolhoz_collective_rating_day')->fetch_row()[0]);
        self::assertSame('7', $this->db->query('SELECT `count` FROM kolhoz_collective_rating')->fetch_row()[0]);
        $this->db->query('DROP TRIGGER slow_archive');
        compact_collective_history($this->db, self::NOW);
        self::assertSame('17', $this->db->query('SELECT `count` FROM kolhoz_collective_rating_day')->fetch_row()[0]);
    }

    public function testDeletionFailureRollsBackArchiveAndSource(): void
    {
        $old = self::NOW - 100 * 86400;
        $this->db->query("INSERT INTO kolhoz_collective_rating (id_user,id_collective,time,`count`) VALUES (3,4,$old,10)");
        $this->db->query("CREATE TRIGGER prevent_delete BEFORE DELETE ON kolhoz_collective_rating FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'");
        try { compact_collective_history($this->db, self::NOW); self::fail('Expected failure'); }
        catch (mysqli_sql_exception $e) { self::assertStringContainsString('test failure', $e->getMessage()); }
        self::assertSame(1, (int)$this->db->query('SELECT COUNT(*) FROM kolhoz_collective_rating')->fetch_row()[0]);
        self::assertSame(0, (int)$this->db->query('SELECT COUNT(*) FROM kolhoz_collective_rating_day')->fetch_row()[0]);
    }
}
