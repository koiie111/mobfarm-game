<?php
require_once __DIR__.'/../../inc/lib/worker_throttle.php';
final class WorkerThrottleTest extends HttpTestCase
{
    protected function setUp(): void {self::resetDb();}
    public function testIntervalValidationAndWorkerGuard(): void
    {
        self::assertSame(1,worker_tick_interval(null));
        self::assertSame(2,worker_tick_interval('2'));
        self::assertFalse(worker_tick_has_work(['gardener'=>0,'garden_time'=>0]));
        self::assertTrue(worker_tick_has_work(['garden_time'=>123]));
        foreach (['','0','-1','1.5',' 1','999999999999999999999999',true] as $bad) {
            try {worker_tick_interval($bad); self::fail('Invalid interval accepted');}
            catch (InvalidArgumentException $e) {self::assertSame('Invalid worker tick interval',$e->getMessage());}
        }
    }
    public function testClaimBoundaryStaleTimeAndRollback(): void
    {
        require_once __DIR__.'/../../inc/db.php';
        $GLOBALS['db']=self::db();
        self::assertTrue(worker_tick_claim(3,100000000,2));
        self::assertFalse(worker_tick_claim(3,100000000,2));
        self::assertFalse(worker_tick_claim(3,99999000,2));
        self::assertFalse(worker_tick_claim(3,101999999,2));
        self::assertTrue(worker_tick_claim(3,102000000,2));
        self::assertSame('104000000',(string)$this->dbValue('SELECT worker_next_tick_us FROM kolhoz_user WHERE id=3'));
        $result=db_tx(static function (): bool {worker_tick_claim(3,104000000,1); return false;});
        self::assertFalse($result);
        self::assertSame('104000000',(string)$this->dbValue('SELECT worker_next_tick_us FROM kolhoz_user WHERE id=3'));
        self::assertTrue(worker_tick_claim(3,104000000,1));
    }
    public function testCrossingWallClockSecondDoesNotShortenInterval(): void
    {
        require_once __DIR__.'/../../inc/db.php';
        $GLOBALS['db']=self::db();
        self::assertTrue(worker_tick_claim(3,100999999,1));
        self::assertFalse(worker_tick_claim(3,101000000,1));
        self::assertFalse(worker_tick_claim(3,101999998,1));
        self::assertTrue(worker_tick_claim(3,101999999,1));
    }
    public function testWorkerFailureKeepsCommittedCooldown(): void
    {
        require_once __DIR__.'/../../inc/db.php';
        $GLOBALS['db']=self::db();
        self::assertTrue(worker_tick_claim(3,100000000,1));
        try {throw new RuntimeException('synthetic worker failure');} catch (RuntimeException $e) {self::assertSame('synthetic worker failure',$e->getMessage());}
        self::assertSame('101000000',(string)$this->dbValue('SELECT worker_next_tick_us FROM kolhoz_user WHERE id=3'));
        self::assertFalse(worker_tick_claim(3,100000000,1));
        self::assertTrue(worker_tick_claim(3,101000000,1));
    }
    public function testTwoProcessesReserveOnlyOneStart(): void
    {
        $db=self::db(); $db->begin_transaction();
        $db->query('SELECT id FROM kolhoz_user WHERE id=3 FOR UPDATE')->free();
        $processes=[];
        try {
            for ($i=0;$i<2;$i++) {
                $pipes=[];
                $p=proc_open([PHP_BINARY,__DIR__.'/../Support/worker_throttle_claim.php','1000000000'],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
                self::assertIsResource($p); $processes[]=[$p,$pipes];
            }
            usleep(200000); $db->commit();
            $out=[];
            foreach ($processes as [$p,$pipes]) {
                $out[]=stream_get_contents($pipes[1]); $error=stream_get_contents($pipes[2]);
                fclose($pipes[1]); fclose($pipes[2]); self::assertSame(0,proc_close($p),$error);
            }
            sort($out); self::assertSame(['claimed','skipped'],$out);
            self::assertSame('1001000000',(string)$this->dbValue('SELECT worker_next_tick_us FROM kolhoz_user WHERE id=3'));
        } finally {$db->rollback();}
    }
    public function testWaitingClaimUsesTimeAfterPlayerLock(): void
    {
        $db = self::db();
        $db->begin_transaction();
        $db->query('SELECT id FROM kolhoz_user WHERE id=3 FOR UPDATE')->free();
        $pipes = [];
        $process = proc_open([PHP_BINARY, __DIR__.'/../Support/worker_throttle_claim.php', 'now'], [1 => ['pipe','w'], 2 => ['pipe','w']], $pipes);
        self::assertIsResource($process);
        try {
            $waiting = false;
            $deadline = microtime(true) + 10;
            do {
                $rows = $db->query('SHOW FULL PROCESSLIST');
                while ($row = $rows->fetch_assoc()) {
                    $sql = $row['Info'] ?? '';
                    if (str_contains($sql, 'worker_next_tick_us') && str_contains($sql, 'FOR UPDATE')) $waiting = true;
                }
                $rows->free();
                if (!$waiting) usleep(50000);
            } while (!$waiting && microtime(true) < $deadline);
            self::assertTrue($waiting, 'Процесс не дождался блокировки игрока');
            usleep(1100000);
            $releasedAt = worker_tick_now_us();
            $db->commit();
            $out = stream_get_contents($pipes[1]);
            $error = stream_get_contents($pipes[2]);
            fclose($pipes[1]); fclose($pipes[2]);
            self::assertSame(0, proc_close($process), $error);
            $process = null;
            self::assertSame('claimed', $out);
            self::assertGreaterThanOrEqual($releasedAt + 1000000, (int)$this->dbValue('SELECT worker_next_tick_us FROM kolhoz_user WHERE id=3'));
        } finally {
            $db->rollback();
            if (is_resource($process)) {
                foreach ($pipes as $pipe) fclose($pipe);
                proc_terminate($process);
                proc_close($process);
            }
        }
    }
    public function testMigrationPreservesAndRejectsIncompatibleColumn(): void
    {
        $db=self::db(); $migrate=require __DIR__.'/../../migrations/0034_worker_next_tick.php';
        $db->query('ALTER TABLE kolhoz_user DROP COLUMN worker_next_tick_us'); $migrate($db);
        self::assertSame('0',(string)$this->dbValue('SELECT worker_next_tick_us FROM kolhoz_user WHERE id=3'));
        $db->query('UPDATE kolhoz_user SET worker_next_tick_us=123 WHERE id=3'); $migrate($db);
        self::assertSame('123',(string)$this->dbValue('SELECT worker_next_tick_us FROM kolhoz_user WHERE id=3'));
        self::assertTrue($db->query('ALTER TABLE kolhoz_user MODIFY worker_next_tick_us INT UNSIGNED NOT NULL DEFAULT 0'), $db->error);
        self::assertTrue($db->query("UPDATE kolhoz_user SET worker_next_tick_us=321 WHERE id=3"), $db->error);
        try {$migrate($db); self::fail('incompatible schema accepted');}
        catch (RuntimeException $e) {self::assertStringContainsString('incompatible',$e->getMessage());}
        self::assertSame('321',(string)$this->dbValue('SELECT worker_next_tick_us FROM kolhoz_user WHERE id=3'));
    }
}
