<?php
require_once __DIR__.'/../../inc/db.php';
final class SlotPurchaseRaceTest extends \PHPUnit\Framework\TestCase
{
    public function testConcurrentPurchasesRespectTheLimitAndPayOnce(): void
    {
        foreach (['farm'=>40,'cellar'=>40,'pet'=>40,'tree'=>40] as $kind=>$limit) $this->runRace($kind,$limit);
    }
    private function runRace(string $kind,int $limit): void
    {
        $this->assertSame('kolhoz_test',TEST_DB_NAME); $this->assertNotFalse(db_connect(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME));
        $suffix=bin2hex(random_bytes(6)); $u='slot_user_'.$suffix; $g='slot_ground_'.$suffix; $dir=sys_get_temp_dir().'/slot-race-'.$suffix; mkdir($dir);
        db_exec("CREATE TABLE `$u` (`id` INT PRIMARY KEY, `rubies` BIGINT, `level` INT NOT NULL DEFAULT 30) ENGINE=InnoDB");
        db_exec("CREATE TABLE `$g` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `gate` INT NOT NULL DEFAULT 0) ENGINE=InnoDB");
        try {
            db_exec("INSERT INTO `$u` (`id`,`rubies`) VALUES (3,10000)"); for ($i=0;$i<$limit-1;$i++) db_exec("INSERT INTO `$g` (`id_user`) VALUES (3)");
            $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=1 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/slots/race.php').' '.escapeshellarg($suffix).' '.escapeshellarg($dir).' '.escapeshellarg($kind);
            $workers=[]; for ($i=0;$i<2;$i++) $workers[]=proc_open($cmd,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes[$i]);
            foreach ($workers as $i=>$worker) {
                fclose($pipes[$i][0]); $out=stream_get_contents($pipes[$i][1]); $err=stream_get_contents($pipes[$i][2]); fclose($pipes[$i][1]); fclose($pipes[$i][2]); $this->assertSame(0,proc_close($worker),$out.$err);
            }
            $this->assertSame((string)$limit,(string)db_val("SELECT COUNT(*) FROM `$g` WHERE `id_user`=3"));
            $this->assertSame('9000',(string)db_val("SELECT `rubies` FROM `$u` WHERE `id`=3"));
            db_exec("DELETE FROM `$g` WHERE `id` >= $limit"); db_exec("UPDATE `$u` SET `rubies`=10000 WHERE `id`=3");
            db_exec("ALTER TABLE `$g` ADD CONSTRAINT `slot_limit` CHECK (`gate`=0)"); db_exec("ALTER TABLE `$g` ALTER `gate` SET DEFAULT 1");
            $worker=proc_open($cmd,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$failed);
            fclose($failed[0]); $out=stream_get_contents($failed[1]); $err=stream_get_contents($failed[2]); fclose($failed[1]); fclose($failed[2]);
            $this->assertNotSame(0,proc_close($worker),$out.$err);
            $this->assertSame((string)($limit-1),(string)db_val("SELECT COUNT(*) FROM `$g` WHERE `id_user`=3"));
            $this->assertSame('10000',(string)db_val("SELECT `rubies` FROM `$u` WHERE `id`=3"));
        } finally {
            db_exec("DROP TABLE IF EXISTS `$g`, `$u`"); foreach (glob($dir.'/*') as $file) unlink($file); rmdir($dir);
        }
    }
}
