<?php
require_once __DIR__.'/../../inc/db.php';
final class MarfaIncomeLockOrderTest extends \PHPUnit\Framework\TestCase
{
    public function testManualAndWorkerIncomeUseTheSameLockOrder(): void
    {
        $this->assertSame('kolhoz_test',TEST_DB_NAME);
        $this->assertNotFalse(db_connect(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME));
        $suffix=bin2hex(random_bytes(6)); $u='marfa_user_'.$suffix; $g='marfa_ground_'.$suffix; $p='marfa_pet_'.$suffix; $ct='marfa_ct_'.$suffix; $cash='marfa_cash_'.$suffix;
        $dir=sys_get_temp_dir().'/marfa-order-'.$suffix; mkdir($dir);
        db_exec("CREATE TABLE `$u` (`id` INT PRIMARY KEY, `money` DECIMAL(65,6), `umoney` BIGINT, `conveyor` INT, `workman` INT, `workman_time` INT, `fooder` INT) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$g` (`id` INT PRIMARY KEY, `id_user` INT, `id_pet` INT, `time_money` INT, `time_money2` INT, `last_rf` INT) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$p` (`id` INT PRIMARY KEY, `money` INT) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$ct` (`id` INT PRIMARY KEY, `money` BIGINT, `nalog` INT) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$cash` (`id_user` INT, `id_collective` INT, `count` BIGINT, `type` VARCHAR(10), `time` INT) ENGINE=InnoDB");
        try {
            db_exec("INSERT INTO `$u` VALUES (3,100,0,1,1,1700010000,0)"); db_exec("INSERT INTO `$g` VALUES (1,3,5,0,18000,0),(2,3,5,0,10800,0)");
            db_exec("INSERT INTO `$p` VALUES (5,100)"); db_exec("INSERT INTO `$ct` VALUES (7,1000,10)");
            $base=escapeshellarg(PHP_BINARY).' -d display_errors=1 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/income/marfa_manual_concurrent.php').' '.escapeshellarg($suffix).' '.escapeshellarg($dir).' ';
            $workers=[]; foreach (['manual','worker'] as $i=>$mode) $workers[]=proc_open($base.$mode,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes[$i]);
            foreach ($workers as $i=>$worker) {
                fclose($pipes[$i][0]); $out=stream_get_contents($pipes[$i][1]); $err=stream_get_contents($pipes[$i][2]); fclose($pipes[$i][1]); fclose($pipes[$i][2]);
                $this->assertSame(0,proc_close($worker),$out.$err);
            }
            $this->assertSame('190.000000',(string)db_val("SELECT `money` FROM `$u` WHERE `id`=3"));
            $this->assertSame('1010',(string)db_val("SELECT `money` FROM `$ct` WHERE `id`=7"));
            $this->assertSame('3600',(string)db_val("SELECT `time_money2` FROM `$g` WHERE `id`=1"));
            $this->assertSame('10800',(string)db_val("SELECT `time_money2` FROM `$g` WHERE `id`=2"));
            db_exec("UPDATE `$u` SET `money`=100, `umoney`=0, `workman`=1 WHERE `id`=3");
            db_exec("UPDATE `$g` SET `time_money2`=18000 WHERE `id`=1");
            $worker=proc_open($base.'stale',[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$stale);
            fclose($stale[0]); $out=stream_get_contents($stale[1]); $err=stream_get_contents($stale[2]); fclose($stale[1]); fclose($stale[2]);
            $this->assertSame(0,proc_close($worker),$out.$err);
            $this->assertSame('100.000000',(string)db_val("SELECT `money` FROM `$u` WHERE `id`=3"));
            $this->assertSame('18000',(string)db_val("SELECT `time_money2` FROM `$g` WHERE `id`=1"));
        } finally {
            db_exec("DROP TABLE IF EXISTS `$cash`, `$ct`, `$p`, `$g`, `$u`");
            foreach (glob($dir.'/*') as $file) unlink($file); rmdir($dir);
        }
    }
}
