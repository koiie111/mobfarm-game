<?php
require_once __DIR__.'/../../inc/db.php';
final class SellRaceEconomyTest extends \PHPUnit\Framework\TestCase
{
    public function testBulkAndSingleSalesCannotPayForTheSameObject(): void
    {
        foreach (['animal','tree'] as $kind) $this->runRace($kind);
    }
    private function runRace(string $kind): void
    {
        $this->assertSame('kolhoz_test',TEST_DB_NAME); $this->assertNotFalse(db_connect(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME));
        $suffix=bin2hex(random_bytes(6)); $u='sell_user_'.$suffix; $g='sell_ground_'.$suffix; $p='sell_pet_'.$suffix; $dir=sys_get_temp_dir().'/sell-race-'.$suffix; mkdir($dir);
        db_exec("CREATE TABLE `$u` (`id` INT PRIMARY KEY, `money` DECIMAL(65,6)) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$g` (`id` INT PRIMARY KEY, `id_user` INT, `id_pet` INT) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$p` (`id` INT PRIMARY KEY, `cena` INT) ENGINE=InnoDB");
        try {
            db_exec("INSERT INTO `$u` VALUES (3,100)"); db_exec("INSERT INTO `$g` VALUES (1,3,5),(2,3,5)"); db_exec("INSERT INTO `$p` VALUES (5,100)");
            $base=escapeshellarg(PHP_BINARY).' -d display_errors=1 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/income/sell_concurrent.php').' '.escapeshellarg($suffix).' '.escapeshellarg($dir).' ';
            $bulk=proc_open($base.'all '.escapeshellarg($kind),[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$bulkPipes);
            $deadline=microtime(true)+5; while (!file_exists($dir.'/ready') && microtime(true)<$deadline) usleep(1000);
            $this->assertFileExists($dir.'/ready');
            $single=proc_open($base.'single '.escapeshellarg($kind),[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$singlePipes);
            usleep(300000); file_put_contents($dir.'/release','1');
            foreach ([[$bulk,$bulkPipes],[$single,$singlePipes]] as [$worker,$pipes]) {
                fclose($pipes[0]); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $this->assertSame(0,proc_close($worker),$out.$err);
            }
            $this->assertSame('200.000000',(string)db_val("SELECT `money` FROM `$u` WHERE `id`=3"));
            $this->assertSame('0',(string)db_val("SELECT COUNT(*) FROM `$g` WHERE `id_pet` != 0"));
            db_exec("UPDATE `$u` SET `money`=100 WHERE `id`=3"); db_exec("UPDATE `$g` SET `id_pet`=5");
            db_exec("ALTER TABLE `$u` ADD CONSTRAINT `sale_limit` CHECK (`money`<=100)");
            $worker=proc_open($base.'all '.escapeshellarg($kind),[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$failed);
            fclose($failed[0]); $out=stream_get_contents($failed[1]); $err=stream_get_contents($failed[2]); fclose($failed[1]); fclose($failed[2]);
            $this->assertNotSame(0,proc_close($worker),$out.$err);
            $this->assertSame('100.000000',(string)db_val("SELECT `money` FROM `$u` WHERE `id`=3"));
            $this->assertSame('2',(string)db_val("SELECT COUNT(*) FROM `$g` WHERE `id_pet` != 0"));
        } finally {
            file_put_contents($dir.'/release','1'); db_exec("DROP TABLE IF EXISTS `$p`, `$g`, `$u`"); foreach (glob($dir.'/*') as $file) unlink($file); rmdir($dir);
        }
    }
}
