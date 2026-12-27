<?php
require_once __DIR__.'/../../inc/db.php';
final class MarfaFeedConcurrencyTest extends \PHPUnit\Framework\TestCase
{
    public function testTwoWorkersCannotSpendTheSameFeed(): void
    {
        $this->assertSame('kolhoz_test',TEST_DB_NAME);
        $this->assertNotFalse(db_connect(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME));
        $suffix=bin2hex(random_bytes(6)); $user='marfa_user_'.$suffix; $ground='marfa_ground_'.$suffix; $pet='marfa_pet_'.$suffix; $warehouse='marfa_warehouse_'.$suffix;
        $dir=sys_get_temp_dir().'/marfa-barrier-'.$suffix; mkdir($dir);
        db_exec("CREATE TABLE `$user` (`id` INT PRIMARY KEY, `workman` INT, `workman_time` INT, `fooder` INT, `conveyor` INT, `kormer` INT, `rating` INT) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$ground` (`id` INT PRIMARY KEY, `id_user` INT, `id_pet` INT, `level` INT, `time` INT) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$pet` (`id` INT PRIMARY KEY, `rating` INT) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$warehouse` (`id` INT PRIMARY KEY, `id_user` INT, `count` INT) ENGINE=InnoDB");
        try {
            db_exec("INSERT INTO `$user` VALUES (3,1,1700010000,1,0,0,0)");
            db_exec("INSERT INTO `$ground` VALUES (1,3,5,1,1700000000),(2,3,5,1,1700000000)");
            db_exec("INSERT INTO `$pet` VALUES (5,2)"); db_exec("INSERT INTO `$warehouse` VALUES (1,3,3)");
            $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/workers/marfa_concurrent.php').' '.escapeshellarg($suffix).' '.escapeshellarg($dir);
            $workers=[]; for ($i=0;$i<2;$i++) $workers[]=proc_open($cmd,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes[$i]);
            foreach ($workers as $i=>$worker) {
                fclose($pipes[$i][0]); $output=stream_get_contents($pipes[$i][1]); $error=stream_get_contents($pipes[$i][2]); fclose($pipes[$i][1]); fclose($pipes[$i][2]);
                $this->assertSame(0,proc_close($worker),$output.$error);
            }
            $this->assertSame('0',(string)db_val("SELECT `count` FROM `$warehouse` WHERE `id`=1"));
            $this->assertSame('1',(string)db_val("SELECT `kormer` FROM `$user` WHERE `id`=3"));
            $this->assertSame('2',(string)db_val("SELECT `rating` FROM `$user` WHERE `id`=3"));
            $this->assertSame('1',(string)db_val("SELECT COUNT(*) FROM `$ground` WHERE `time`>1700000000"));
        } finally {
            db_exec("DROP TABLE IF EXISTS `$warehouse`, `$pet`, `$ground`, `$user`");
            foreach (glob($dir.'/*') as $file) unlink($file); rmdir($dir);
        }
    }
}
