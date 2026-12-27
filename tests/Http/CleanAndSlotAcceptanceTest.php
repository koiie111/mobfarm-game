<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

final class CleanAndSlotAcceptanceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>99, 'rating'=>0, 'rubies'=>10000, 'time_cp'=>time()+3600,
            'count_cp'=>2, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->dbExec("INSERT INTO kolhoz_quarry (id,name,`count`,cena) VALUES (1,'Камень',1,1)");
        $this->loginAs('t_mid');
    }

    public static function cleans(): array
    {
        return [
            'ферма'=>['myfarm&clean_grounds','kolhoz_ground','id_plant','cultivator',20],
            'погреб'=>['mycellar&clean_polks','kolhoz_polka2','id_plant2','cultivator2',0],
            'пруды'=>['f_myfarm&clean_grounds','kolhoz_ground_f','id_plant','cultivator',20],
        ];
    }

    public static function slots(): array
    {
        return [
            'ферма'=>['myfarm&new_ground','kolhoz_ground',40,1000],
            'погреб'=>['mycellar&new_polka2','kolhoz_polka2',40,1000],
            'загоны'=>['mypetfarm&new_petground','kolhoz_petground',40,1000],
            'деревья'=>['mytreefarm&new_petground','kolhoz_treeground',40,1000],
            'пруды'=>['f_myfarm&new_ground','kolhoz_ground_f',45,0],
            'шахты'=>['mymine&new_mine','kolhoz_mine',50,0],
        ];
    }

    private function action(string $route): string
    {
        $body=$this->get('?'.$route, false)['body'];
        preg_match('~href="(\?'.preg_quote($route,'~').'&ok[^" ]*)"~', $body, $m);
        self::assertArrayHasKey(1,$m);
        return html_entity_decode($m[1]);
    }

    /** Два подтверждения из независимых сессий на один исходный снимок. */
    private function race(string $route, string $table, string $event): array
    {
        $first=$this->action($route);
        $jar=tempnam(sys_get_temp_dir(),'eco-slot-');
        $multi=curl_multi_init(); $handles=[];
        try {
            self::assertTrue(copy($this->jar(),$jar));
            $this->newSession(); $this->loginAs('t_mid'); $second=$this->action($route);
            self::assertNotSame(file_get_contents($jar),file_get_contents($this->jar()));
            self::assertTrue(self::db()->query("CREATE TRIGGER eco_slot_delay BEFORE $event ON `$table` FOR EACH ROW DO SLEEP(0.05)"));
            foreach ([[$first,$jar],[$second,$this->jar()]] as [$path,$cookie]) {
                $h=curl_init(TEST_BASE.'/'.$path);
                curl_setopt_array($h,[CURLOPT_COOKIEFILE=>$cookie,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>25]);
                curl_multi_add_handle($multi,$h); $handles[]=$h;
            }
            do { self::assertSame(CURLM_OK,curl_multi_exec($multi,$running)); if ($running) curl_multi_select($multi,0.2); } while ($running);
            $codes=[];
            foreach ($handles as $h) { self::assertSame('',curl_error($h)); $codes[]=curl_getinfo($h,CURLINFO_HTTP_CODE); }
            sort($codes);
            return $codes;
        } finally {
            foreach ($handles as $h) curl_multi_remove_handle($multi,$h);
            curl_multi_close($multi); unlink($jar); self::db()->query('DROP TRIGGER IF EXISTS eco_slot_delay');
        }
    }

    #[DataProvider('cleans')]
    public function testConcurrentCleaningPreservesForeignRows(string $route,string $table,string $plant,string $cultivator,int $price): void
    {
        $this->dbExec("DELETE FROM `$table` WHERE id_user IN (2,3)");
        for ($i=0;$i<4;$i++) $this->dbExec("INSERT INTO `$table` (id_user,`$plant`,`$cultivator`) VALUES (3,1,'1')");
        $this->dbExec("INSERT INTO `$table` (id_user,`$plant`,`$cultivator`) VALUES (2,1,'1')");
        $foreign=self::db()->query("SELECT * FROM `$table` WHERE id_user=2")->fetch_all(MYSQLI_ASSOC);
        self::assertSame([302,409],$this->race($route,$table,'UPDATE'));
        self::assertSame((string)(10000-$price),$this->user('t_mid')['rubies']);
        self::assertSame('3',(string)$this->user('t_mid')['count_cp']);
        self::assertSame(0,(int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE id_user=3 AND (`$plant`<>0 OR `$cultivator`<>'0')"));
        self::assertSame($foreign,self::db()->query("SELECT * FROM `$table` WHERE id_user=2")->fetch_all(MYSQLI_ASSOC));
    }

    #[DataProvider('slots')]
    public function testConcurrentPurchasesRespectCurrentLimit(string $route,string $table,int $limit,int $price): void
    {
        $this->dbExec("DELETE FROM `$table` WHERE id_user=3");
        for ($i=1;$i<$limit;$i++) $this->dbExec("INSERT INTO `$table` (id_user) VALUES (3)");
        $foreign=self::db()->query("SELECT * FROM `$table` WHERE id_user<>3 ORDER BY id")->fetch_all(MYSQLI_ASSOC);
        $codes=$this->race($route,$table,'INSERT');
        self::assertContains($codes[0],[200,302]); self::assertContains($codes[1],[200,302]);
        self::assertSame($limit,(int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE id_user=3"));
        self::assertSame((string)(10000-$price),$this->user('t_mid')['rubies']);
        self::assertSame($foreign,self::db()->query("SELECT * FROM `$table` WHERE id_user<>3 ORDER BY id")->fetch_all(MYSQLI_ASSOC));
    }

    #[DataProvider('slots')]
    public function testPurchaseUsesCountAndBalanceAtExecution(string $route,string $table,int $limit,int $price): void
    {
        $this->dbExec("DELETE FROM `$table` WHERE id_user=3");
        for ($i=0;$i<4;$i++) $this->dbExec("INSERT INTO `$table` (id_user) VALUES (3)");
        $path=$this->action($route);
        $this->dbExec("INSERT INTO `$table` (id_user) VALUES (3)");
        $this->setUser('t_mid',['rubies'=>24]);
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(5,(int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE id_user=3"));
        self::assertSame('24',$this->user('t_mid')['rubies']);
        $this->setUser('t_mid',['rubies'=>25]);
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(6,(int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE id_user=3"));
        self::assertSame('0',$this->user('t_mid')['rubies']);
    }

    public function testCleaningAnotherDomainInvalidatesOldConfirmation(): void
    {
        $farm=$this->action('myfarm&clean_grounds');
        $cellar=$this->action('mycellar&clean_polks');
        self::assertSame(200,$this->get($cellar,false)['code']);
        self::assertSame('3',(string)$this->user('t_mid')['count_cp']);
        self::assertSame(409,$this->get($farm,false)['code']);
        self::assertSame('10000',$this->user('t_mid')['rubies']);
        self::assertSame(200,$this->get($this->action('myfarm&clean_grounds'),false)['code']);
        self::assertSame('9970',$this->user('t_mid')['rubies']);
    }
}
