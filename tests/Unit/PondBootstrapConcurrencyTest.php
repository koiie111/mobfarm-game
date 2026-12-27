<?php
require_once __DIR__.'/../../inc/db.php';
final class PondBootstrapConcurrencyTest extends \PHPUnit\Framework\TestCase
{
    public function testConcurrentFirstVisitsCreateOnlyFourPonds(): void
    {
        $this->runConcurrentVisits(0);
        $this->runConcurrentVisits(2);
        $this->runConcurrentVisits(4);
    }
    private function runConcurrentVisits(int $initial): void
    {
        $this->assertSame('kolhoz_test', TEST_DB_NAME);
        $this->assertNotFalse(db_connect(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME));
        $suffix=bin2hex(random_bytes(6)); $user='pond_user_'.$suffix; $ground='pond_ground_'.$suffix;
        $dir=sys_get_temp_dir().'/pond-barrier-'.$suffix; mkdir($dir);
        db_exec("CREATE TABLE `$user` (`id` INT PRIMARY KEY) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$ground` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `cultivator` ENUM('0','1') DEFAULT '0') ENGINE=InnoDB");
        try {
            db_exec("INSERT INTO `$user` VALUES (3)");
            for ($i=0;$i<$initial;$i++) db_exec("INSERT INTO `$ground` (`id_user`,`cultivator`) VALUES (3, '1')");
            $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/f_myfarm/bootstrap_worker.php').' '.escapeshellarg($suffix).' '.escapeshellarg($dir);
            $workers=[];
            for ($i=0;$i<2;$i++) $workers[]=proc_open($cmd,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes[$i]);
            foreach ($workers as $i=>$worker) {
                fclose($pipes[$i][0]); $output=stream_get_contents($pipes[$i][1]); $error=stream_get_contents($pipes[$i][2]); fclose($pipes[$i][1]); fclose($pipes[$i][2]);
                $this->assertSame(0,proc_close($worker),$output.$error);
            }
            $this->assertSame('4',(string)db_val("SELECT COUNT(*) FROM `$ground` WHERE `id_user`=3"));
        } finally {
            db_exec("DROP TABLE IF EXISTS `$ground`, `$user`");
            foreach (glob($dir.'/*') as $file) unlink($file); rmdir($dir);
        }
    }
}
