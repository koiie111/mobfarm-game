<?php
require_once __DIR__.'/../../inc/db.php';
final class IncomeRefreshConcurrencyTest extends \PHPUnit\Framework\TestCase
{
    public function testRefreshCannotRestoreAlreadyCollectedIncome(): void
    {
        foreach (['pet','tree'] as $kind) $this->runRace($kind);
    }
    private function runRace(string $kind): void
    {
        $this->assertSame('kolhoz_test',TEST_DB_NAME); $this->assertNotFalse(db_connect(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME));
        $suffix=bin2hex(random_bytes(6)); $u='refresh_user_'.$suffix; $g='refresh_ground_'.$suffix; $p='refresh_pet_'.$suffix; $dir=sys_get_temp_dir().'/refresh-race-'.$suffix; mkdir($dir);
        db_exec("CREATE TABLE `$u` (`id` INT PRIMARY KEY, `money` DECIMAL(65,6), `umoney` BIGINT, `conveyor` INT, `vetriak_time` INT NOT NULL DEFAULT 0) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$g` (`id` INT PRIMARY KEY, `id_user` INT, `id_pet` INT, `time` INT, `time_money` INT, `time_money2` INT, `last_rf` INT) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$p` (`id` INT PRIMARY KEY, `money` INT) ENGINE=InnoDB");
        try {
            db_exec("INSERT INTO `$u` VALUES (3,100,0,1,0)"); db_exec("INSERT INTO `$g` VALUES (1,3,5,1700001000,0,18000,1699996400)"); db_exec("INSERT INTO `$p` VALUES (5,100)");
            $base=escapeshellarg(PHP_BINARY).' -d display_errors=1 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/income/refresh_concurrent.php').' '.escapeshellarg($suffix).' '.escapeshellarg($dir).' '.escapeshellarg($kind).' ';
            $refresh=proc_open($base.'refresh',[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$refreshPipes);
            $deadline=microtime(true)+5; while (!file_exists($dir.'/ready') && microtime(true)<$deadline) usleep(1000);
            $this->assertFileExists($dir.'/ready');
            $collector=proc_open($base.'collect',[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$collectPipes);
            fclose($collectPipes[0]); $out=stream_get_contents($collectPipes[1]); $err=stream_get_contents($collectPipes[2]); fclose($collectPipes[1]); fclose($collectPipes[2]);
            $this->assertSame(0,proc_close($collector),$out.$err); file_put_contents($dir.'/release','1');
            fclose($refreshPipes[0]); $out=stream_get_contents($refreshPipes[1]); $err=stream_get_contents($refreshPipes[2]); fclose($refreshPipes[1]); fclose($refreshPipes[2]);
            $this->assertSame(0,proc_close($refresh),$out.$err);
            $this->assertSame('200.000000',(string)db_val("SELECT `money` FROM `$u` WHERE `id`=3"));
            $this->assertSame('3600',(string)db_val("SELECT `time_money2` FROM `$g` WHERE `id`=1"));
            db_exec("UPDATE `$g` SET `time`=1000, `time_money2`=0, `last_rf`=100 WHERE `id`=1");
            $worker=proc_open($base.'monotonic',[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$monotonic);
            fclose($monotonic[0]); $out=stream_get_contents($monotonic[1]); $err=stream_get_contents($monotonic[2]); fclose($monotonic[1]); fclose($monotonic[2]);
            $this->assertSame(0,proc_close($worker),$out.$err);
            $this->assertSame('1',(string)db_val("SELECT `time_money2` FROM `$g` WHERE `id`=1"));
            $this->assertSame('101',(string)db_val("SELECT `last_rf` FROM `$g` WHERE `id`=1"));
            db_exec("UPDATE `$g` SET `time`=95, `time_money2`=0, `last_rf`=90 WHERE `id`=1");
            $worker=proc_open($base.'boundary',[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$boundary);
            fclose($boundary[0]); $out=stream_get_contents($boundary[1]); $err=stream_get_contents($boundary[2]); fclose($boundary[1]); fclose($boundary[2]);
            $this->assertSame(0,proc_close($worker),$out.$err);
            $this->assertSame('5',(string)db_val("SELECT `time_money2` FROM `$g` WHERE `id`=1"));
            $this->assertSame('101',(string)db_val("SELECT `last_rf` FROM `$g` WHERE `id`=1"));
        } finally {
            file_put_contents($dir.'/release','1'); db_exec("DROP TABLE IF EXISTS `$p`, `$g`, `$u`"); foreach (glob($dir.'/*') as $file) unlink($file); rmdir($dir);
        }
    }
}
