<?php
require_once __DIR__.'/../../inc/db.php';
final class CellarInitializationConcurrencyTest extends \PHPUnit\Framework\TestCase
{
    public function testTwoRequestsFillOnlyMissingShelves(): void
    {
        foreach ([0,2,4] as $initial) $this->runConcurrentVisits($initial);
    }
    private function runConcurrentVisits(int $initial): void
    {
        self::assertSame('kolhoz_test',TEST_DB_NAME);
        self::assertNotFalse(db_connect(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME));
        $suffix=bin2hex(random_bytes(6)); $user='cellar_user_'.$suffix; $shelf='cellar_shelf_'.$suffix;
        $dir=sys_get_temp_dir().'/cellar_init_'.$suffix; mkdir($dir);
        db_exec("CREATE TABLE `$user` (`id` INT PRIMARY KEY) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$shelf` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `id_plant2` INT DEFAULT 0, `cultivator2` ENUM('0','1') DEFAULT '0') ENGINE=InnoDB");
        try {
            db_exec("INSERT INTO `$user` VALUES (3),(4)");
            for ($i=0;$i<$initial;$i++) db_exec("INSERT INTO `$shelf` (`id_user`,`id_plant2`,`cultivator2`) VALUES (3,?, '0')",[100+$i]);
            db_exec("INSERT INTO `$shelf` (`id_user`,`id_plant2`,`cultivator2`) VALUES (4,9,'0')");
            $before=db_all("SELECT id,id_plant2,cultivator2 FROM `$shelf` WHERE id_user=3 ORDER BY id");
            $cmd=escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../Support/cellar/initialize_worker.php').' '.escapeshellarg($suffix).' '.escapeshellarg($dir);
            $workers=[]; for ($i=0;$i<2;$i++) $workers[]=proc_open($cmd,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes[$i]);
            foreach ($workers as $i=>$worker) {
                self::assertIsResource($worker); fclose($pipes[$i][0]); $out=stream_get_contents($pipes[$i][1]); $err=stream_get_contents($pipes[$i][2]); fclose($pipes[$i][1]); fclose($pipes[$i][2]);
                self::assertSame(0,proc_close($worker),$out.$err);
            }
            self::assertSame('4',(string)db_val("SELECT COUNT(*) FROM `$shelf` WHERE id_user=3"));
            self::assertSame($before,db_all("SELECT id,id_plant2,cultivator2 FROM `$shelf` WHERE id_user=3 AND id_plant2<>0 ORDER BY id"));
            self::assertSame('1',(string)db_val("SELECT COUNT(*) FROM `$shelf` WHERE id_user=4 AND id_plant2=9"));
            self::assertSame((string)(4-$initial),(string)db_val("SELECT COUNT(*) FROM `$shelf` WHERE id_user=3 AND id_plant2=0 AND cultivator2='1'"));
        } finally { db_exec("DROP TABLE IF EXISTS `$shelf`, `$user`"); foreach (glob($dir.'/*') as $file) unlink($file); rmdir($dir); }
    }
}
