<?php
use PHPUnit\Framework\Attributes\DataProvider;

final class AnimalBulkPurchaseRaceTest extends HttpTestCase
{
    public static function races(): array
    {
        $cases=[];
        foreach (['pet','tree'] as $kind) foreach (['all','single','slot'] as $other) $cases[]=[$kind,$other];
        return $cases;
    }
    #[DataProvider('races')]
    public function testConcurrentPurchasesChargeExactlyTheFilledPlaces(string $kind,string $other): void
    {
        self::resetDb();
        $ground=$kind==='pet'?'kolhoz_petground':'kolhoz_treeground';
        $catalog=$kind==='pet'?'kolhoz_pet':'kolhoz_tree';
        $this->dbExec('UPDATE kolhoz_user SET level=99,money=10000,rubies=10000 WHERE id=3');
        $this->dbExec("DELETE FROM `$ground` WHERE id_user=3");
        $this->dbExec("INSERT INTO `$ground` (id,id_user) VALUES (1,3),(2,3),(3,3),(4,3)");
        $this->dbExec("UPDATE `$catalog` SET cena=100,level=1 WHERE id=1");
        $dir=sys_get_temp_dir().'/bulk-race-'.bin2hex(random_bytes(6)); mkdir($dir);
        $workers=[]; $pipes=[];
        try {
            self::db()->begin_transaction();
            $this->dbValue('SELECT id FROM kolhoz_user WHERE id=3 FOR UPDATE');
            foreach (['all',$other] as $i=>$mode) {
                $cmd=escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../Support/bulk/concurrent.php').' '.escapeshellarg($kind).' '.escapeshellarg($mode).' '.escapeshellarg($dir).' '.$i;
                $workers[$i]=proc_open($cmd,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes[$i]);
            }
            $deadline=microtime(true)+8;
            while ((!file_exists($dir.'/0') || !file_exists($dir.'/1')) && microtime(true)<$deadline) usleep(1000);
            self::assertFileExists($dir.'/0'); self::assertFileExists($dir.'/1');
            file_put_contents($dir.'/go','1');
            self::db()->commit();
            foreach ($workers as $i=>$worker) {
                fclose($pipes[$i][0]); $out=stream_get_contents($pipes[$i][1]); $err=stream_get_contents($pipes[$i][2]);
                fclose($pipes[$i][1]); fclose($pipes[$i][2]);
                self::assertSame(0,proc_close($worker),$out.$err);
            }
            $filled=(int)$this->dbValue("SELECT COUNT(*) FROM `$ground` WHERE id_user=3 AND id_pet=1");
            self::assertGreaterThanOrEqual(4,$filled);
            self::assertSame(10000-$filled*100,(int)$this->dbValue('SELECT money FROM kolhoz_user WHERE id=3'));
            self::assertSame($other==='slot'?5:4,(int)$this->dbValue("SELECT COUNT(*) FROM `$ground` WHERE id_user=3"));
            // Повтор покупки без новых пустых мест не должен повторно списывать.
            $this->loginAs('t_mid');
            $route=$kind==='pet'?'mypetfarm':'mytreefarm'; $action=$kind==='pet'?'buy_all':'buy_tree_all';
            $this->get('?'.$route); $token=$this->csrfToken();
            $this->get('?'.$route.'&'.$action.'&select=1&ok&t='.$token,false);
            $after=(int)$this->dbValue('SELECT money FROM kolhoz_user WHERE id=3');
            $this->get('?'.$route.'&'.$action.'&select=1&ok&t='.$token,false);
            self::assertSame($after,(int)$this->dbValue('SELECT money FROM kolhoz_user WHERE id=3'));
        } finally {
            self::db()->rollback(); file_put_contents($dir.'/go','1');
            foreach (glob($dir.'/*') as $file) unlink($file); rmdir($dir);
        }
    }
}
