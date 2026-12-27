<?php
require_once __DIR__.'/../../inc/db.php';
final class TreeIncomeConcurrencyTest extends \PHPUnit\Framework\TestCase
{
    public function testTwoCollectorsDoNotReceiveTheSameIncome(): void
    {
        $this->runConcurrent('all');
        $this->runConcurrent('single');
    }
    private function runConcurrent(string $mode): void
    {
        $this->assertSame('kolhoz_test',TEST_DB_NAME);
        $this->assertNotFalse(db_connect(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME));
        $suffix=bin2hex(random_bytes(6)); $user='income_user_'.$suffix; $ground='income_ground_'.$suffix; $pet='income_pet_'.$suffix; $ct='income_ct_'.$suffix; $cash='income_cash_'.$suffix;
        $dir=sys_get_temp_dir().'/income-barrier-'.$suffix; mkdir($dir);
        db_exec("CREATE TABLE `$user` (`id` INT PRIMARY KEY, `money` DECIMAL(65,6), `umoney` BIGINT, `conveyor2` INT, `vetriak_time` INT NOT NULL DEFAULT 0) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$ground` (`id` INT PRIMARY KEY, `id_user` INT, `id_pet` INT, `time_money` INT, `time_money2` INT, `last_rf` INT) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$pet` (`id` INT PRIMARY KEY, `money` INT) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$ct` (`id` INT PRIMARY KEY, `money` BIGINT, `nalog` INT) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$cash` (`id_user` INT, `id_collective` INT, `count` BIGINT, `type` VARCHAR(10), `time` INT) ENGINE=InnoDB");
        try {
            db_exec("INSERT INTO `$user` VALUES (3,100,0,1,0)"); db_exec("INSERT INTO `$ground` VALUES (1,3,5,0,18000,0),(2,3,5,0,10800,0)");
            db_exec("INSERT INTO `$pet` VALUES (5,100)"); db_exec("INSERT INTO `$ct` VALUES (7,1000,10)");
            $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/income/tree_concurrent.php').' '.escapeshellarg($suffix).' '.escapeshellarg($dir).' '.escapeshellarg($mode);
            $workers=[]; for ($i=0;$i<2;$i++) $workers[]=proc_open($cmd,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes[$i]);
            foreach ($workers as $i=>$worker) {
                fclose($pipes[$i][0]); $output=stream_get_contents($pipes[$i][1]); $error=stream_get_contents($pipes[$i][2]); fclose($pipes[$i][1]); fclose($pipes[$i][2]);
                $this->assertSame(0,proc_close($worker),$output.$error);
            }
            $this->assertSame('190.000000',(string)db_val("SELECT `money` FROM `$user` WHERE `id`=3"));
            $this->assertSame('1010',(string)db_val("SELECT `money` FROM `$ct` WHERE `id`=7"));
            $this->assertSame('3600',(string)db_val("SELECT `time_money2` FROM `$ground` WHERE `id`=1"));
            $this->assertSame('10800',(string)db_val("SELECT `time_money2` FROM `$ground` WHERE `id`=2"));
            $this->assertSame($mode === 'single' ? '1' : '0',(string)db_val("SELECT COUNT(*) FROM `$cash`"));
        } finally {
            db_exec("DROP TABLE IF EXISTS `$cash`, `$ct`, `$pet`, `$ground`, `$user`");
            foreach (glob($dir.'/*') as $file) unlink($file); rmdir($dir);
        }
    }
}
