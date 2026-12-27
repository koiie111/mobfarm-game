<?php
declare(strict_types=1);

final class PendingIncomeRaceTest extends HttpTestCase
{
    /** @return array{resource,array<int,resource>} */
    private function worker(string $mode, string $dir): array
    {
        $process=proc_open([PHP_BINARY,__DIR__.'/../Support/pending_income/worker.php',$mode,$dir], [1=>['pipe','w'],2=>['pipe','w']], $pipes);
        self::assertIsResource($process);
        return [$process,$pipes];
    }

    /** @param array{resource,array<int,resource>} $worker */
    private function finish(array $worker): string
    {
        [$process,$pipes]=$worker;
        $out=stream_get_contents($pipes[1]); $error=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0,proc_close($process),$error);
        return $out;
    }

    private function waitForSql(string $needle, int $minimum): void
    {
        $deadline=microtime(true)+10;
        do {
            $found=0;
            $rows=self::db()->query('SHOW FULL PROCESSLIST');
            while ($row=$rows->fetch_assoc()) if (str_contains($row['Info'] ?? '',$needle)) $found++;
            if ($found >= $minimum) return;
            usleep(20000);
        } while (microtime(true)<$deadline);
        self::fail('Ожидаемый SQL не достиг блокировки');
    }

    public function testWriterAfterTakeIsNotCleared(): void
    {
        self::resetDb();
        $this->dbExec('UPDATE kolhoz_user SET umoney = 123 WHERE id = 3');
        $dir=sys_get_temp_dir().'/pending-'.bin2hex(random_bytes(6)); mkdir($dir);
        try {
            $reader=$this->worker('hold',$dir);
            $deadline=microtime(true)+10;
            while (!is_file($dir.'/ready') && microtime(true)<$deadline) usleep(20000);
            self::assertFileExists($dir.'/ready');
            $writer=$this->worker('writer',$dir);
            $this->waitForSql('UPDATE `kolhoz_user` SET `umoney` =',1);
            file_put_contents($dir.'/release','1');
            self::assertSame('123',$this->finish($reader));
            self::assertSame('written',$this->finish($writer));
            self::assertSame('456',(string)$this->dbValue('SELECT umoney FROM kolhoz_user WHERE id = 3'));
        } finally {
            file_put_contents($dir.'/release','1');
            foreach (glob($dir.'/*') as $file) unlink($file);
            rmdir($dir);
        }
    }

    public function testNewIncomeBeforeTakeReplacesStaleSnapshot(): void
    {
        self::resetDb();
        $this->dbExec('UPDATE kolhoz_user SET umoney = 123 WHERE id = 3');
        $dir=sys_get_temp_dir().'/pending-'.bin2hex(random_bytes(6)); mkdir($dir);
        $db=self::db(); $db->begin_transaction();
        $db->query('SELECT id FROM kolhoz_user WHERE id = 3 FOR UPDATE');
        try {
            $reader=$this->worker('read',$dir);
            $this->waitForSql('SELECT `umoney` FROM `kolhoz_user`',1);
            $db->query('UPDATE kolhoz_user SET umoney = 456 WHERE id = 3');
            $db->commit();
            self::assertSame('456',$this->finish($reader));
            self::assertSame('0',(string)$this->dbValue('SELECT umoney FROM kolhoz_user WHERE id = 3'));
        } finally {
            $db->rollback(); rmdir($dir);
        }
    }

    public function testTwoConcurrentReadersConsumeOnlyOnce(): void
    {
        self::resetDb();
        $this->dbExec('UPDATE kolhoz_user SET umoney = 123 WHERE id = 3');
        $dir=sys_get_temp_dir().'/pending-'.bin2hex(random_bytes(6)); mkdir($dir);
        $db=self::db(); $db->begin_transaction();
        $db->query('SELECT id FROM kolhoz_user WHERE id = 3 FOR UPDATE');
        try {
            $first=$this->worker('read',$dir); $second=$this->worker('read',$dir);
            $this->waitForSql('SELECT `umoney` FROM `kolhoz_user`',2);
            $db->commit();
            $out=[$this->finish($first),$this->finish($second)]; sort($out);
            self::assertSame(['123','none'],$out);
            self::assertSame('0',(string)$this->dbValue('SELECT umoney FROM kolhoz_user WHERE id = 3'));
        } finally {
            $db->rollback(); rmdir($dir);
        }
    }

    public function testLargeIncomeAppearsExactlyOnceInRealPage(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->dbExec('UPDATE kolhoz_user SET umoney = ? WHERE id = 3',['9007199254740993']);
        $first=$this->get('?settings',false);
        self::assertSame(200,$first['code']);
        self::assertStringContainsString('9007199254740993 мон.',$first['body']);
        $second=$this->get('?settings',false);
        self::assertStringNotContainsString('9007199254740993 мон.',$second['body']);
        self::assertSame('0',(string)$this->dbValue('SELECT umoney FROM kolhoz_user WHERE id = 3'));
    }
}
