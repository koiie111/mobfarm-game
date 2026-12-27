<?php
require_once __DIR__.'/../Support/ManualFoodLinks.php';

final class ManualFoodHttpTest extends HttpTestCase
{
    use ManualFoodLinks;

    private string $table;
    private string $route;
    private int $ground;
    private int $stock;

    private function prepare(bool $tree, bool $single): string
    {
        self::resetDb();
        $this->newSession();
        $this->table=$tree?'kolhoz_treeground':'kolhoz_petground';
        $this->route=$tree?'mytreefarm':'mypetfarm';
        $catalog=$tree?'kolhoz_tree':'kolhoz_pet';
        $pet=(int)$this->dbValue("SELECT MIN(id) FROM `$catalog`");
        $plant=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_plant');
        $this->dbExec("UPDATE `$catalog` SET rating=10 WHERE id=?",[$pet]);
        $this->setUser('t_novice',[
            'level'=>99,'rating'=>0,'fooder'=>1,'fooder2'=>1,'kormer'=>0,'udob'=>0,
            'gardener'=>0,'trofim'=>0,'workman'=>0,
        ]);
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user=2');
        $this->dbExec('INSERT INTO kolhoz_collective_user (id_user,id_collective,status,rating) VALUES (2,1,7,0)');
        $this->dbExec('UPDATE kolhoz_collective SET rating=0 WHERE id=1');
        $this->dbExec('DELETE FROM kolhoz_collective_rating');
        $this->dbExec("DELETE FROM `$this->table` WHERE id_user=2");
        // Четыре места исключают автодобор; last_rf исключает посторонний тик дохода.
        $this->dbExec("INSERT INTO `$this->table` (id_user,id_pet,level,time) VALUES (2,?,1,0),(2,?,1,0),(2,0,1,0),(2,?,1,?)",[$pet,$pet,$pet,time()+100000]);
        $this->dbExec("UPDATE `$this->table` SET last_rf=? WHERE id_user=2",[time()+200000]);
        $this->ground=(int)$this->dbValue("SELECT MIN(id) FROM `$this->table` WHERE id_user=2");
        $this->dbExec('DELETE FROM kolhoz_warehouse WHERE id_user=2');
        $this->dbExec("INSERT INTO kolhoz_warehouse (id_user,id_plant,`count`,arena) VALUES (2,?,4,'0')",[$plant]);
        $this->stock=(int)self::db()->insert_id;
        $this->loginAs('t_novice');
        return $this->foodLink($this->route, $single ? $this->ground : null, $this->stock);
    }

    public function testStockWithoutPlantHasFallbackLabel(): void
    {
        foreach ([false, true] as $tree) {
            $this->prepare($tree, true);
            $this->dbExec('UPDATE kolhoz_warehouse SET id_plant=999999 WHERE id=?', [$this->stock]);
            $page=$this->get('?'.$this->route.'&food='.$this->ground);
            self::assertStringContainsString('Неизвестное растение', $page['body']);
        }
    }

    private function snapshot(): array
    {
        $state=[];
        foreach ([$this->table,'kolhoz_warehouse','kolhoz_collective','kolhoz_collective_user','kolhoz_collective_rating'] as $table) {
            $state[$table]=self::db()->query("SELECT * FROM `$table` ORDER BY id")->fetch_all(MYSQLI_ASSOC);
        }
        $user=$this->user('t_novice');
        foreach (['money','rubies','rating','kormer','udob'] as $key) $state[$key]=$user[$key];
        return $state;
    }

    private function assertFed(bool $tree, bool $single): void
    {
        self::assertSame(1,(int)$this->dbValue('SELECT `count` FROM kolhoz_warehouse WHERE id=?',[$this->stock]));
        self::assertSame(1,(int)$this->dbValue("SELECT COUNT(*) FROM `$this->table` WHERE id_user=2 AND time>0 AND time<?",[time()+20000]));
        self::assertSame(0,(int)$this->dbValue("SELECT time FROM `$this->table` WHERE id=?",[$this->ground+1]));
        $user=$this->user('t_novice');
        self::assertGreaterThan(0,(float)$user['rating']);
        self::assertSame($tree?1:($single?0:1),(int)$user[$tree?'udob':'kormer']);
        $reward=(float)$this->dbValue('SELECT rating FROM kolhoz_collective WHERE id=1');
        self::assertGreaterThan(0,$reward);
        self::assertEqualsWithDelta((float)$user['rating']*1.6,$reward,0.500001);
        self::assertEquals($reward,(float)$this->dbValue('SELECT rating FROM kolhoz_collective_user WHERE id_user=2'));
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_rating WHERE id_user=2'));
        self::assertEquals($reward,(float)$this->dbValue('SELECT `count` FROM kolhoz_collective_rating WHERE id_user=2'));
    }

    public function testCsrfAndPartialSuccess(): void
    {
        foreach ([false,true] as $tree) foreach ([false,true] as $single) {
            $path=$this->prepare($tree,$single);
            $before=$this->snapshot();
            self::assertSame(403,$this->get(preg_replace('/&t=[a-f0-9]{64}/','',$path),false)['code']);
            self::assertSame($before,$this->snapshot());
            self::assertSame(409,$this->get(preg_replace('/&once=[a-f0-9]{64}/','',$path),false)['code']);
            self::assertSame($before,$this->snapshot());
            self::assertSame(200,$this->get($path)['code']);
            $this->assertFed($tree,$single);
            $after=$this->snapshot();
            self::assertContains($this->get($path,false)['code'], [200, 409]);
            self::assertSame($after,$this->snapshot());
            // Новый цикл: у места снова есть вместимость и на складе есть порция.
            $this->dbExec("UPDATE `$this->table` SET time=0 WHERE id=?", [$this->ground]);
            $this->dbExec('UPDATE kolhoz_warehouse SET `count`=4 WHERE id=?', [$this->stock]);
            $after=$this->snapshot();
            self::assertSame(409,$this->get($path,false)['code']);
            self::assertSame($after,$this->snapshot());
            $fresh=$this->foodLink($this->route, $single ? $this->ground : null, $this->stock);
            self::assertSame(200,$this->get($fresh)['code']);
            self::assertSame(1,(int)$this->dbValue('SELECT `count` FROM kolhoz_warehouse WHERE id=?',[$this->stock]));
            self::assertSame(2,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_rating WHERE id_user=2'));
        }
    }

    public function testIndependentSessionsShareTheLastPortion(): void
    {
        foreach ([false, true] as $tree) foreach ([false, true] as $single) {
            $first = $this->prepare($tree, $single);
            $firstJar = tempnam(sys_get_temp_dir(), 'food-session-');
            $multi = curl_multi_init();
            $handles = [];
            try {
                self::assertTrue(copy($this->jar(), $firstJar));
                $this->newSession();
                $this->loginAs('t_novice');
                $second = $this->foodLink($this->route, $single ? $this->ground : null, $this->stock);
                self::assertNotSame(file_get_contents($firstJar), file_get_contents($this->jar()));
                // Удерживаем блокировку места во время пересечения двух HTTP-запросов.
                self::assertTrue(self::db()->query("CREATE TRIGGER food_delay BEFORE UPDATE ON `$this->table` FOR EACH ROW DO SLEEP(0.2)"));
                foreach ([[$first, $firstJar], [$second, $this->jar()]] as [$path, $jar]) {
                    $handle = curl_init(TEST_BASE.'/'.$path);
                    curl_setopt_array($handle, [CURLOPT_COOKIEFILE => $jar, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
                    curl_multi_add_handle($multi, $handle);
                    $handles[] = $handle;
                }
                do {
                    self::assertSame(CURLM_OK, curl_multi_exec($multi, $running));
                    if ($running) curl_multi_select($multi, 0.2);
                } while ($running);
                foreach ($handles as $handle) {
                    self::assertSame('', curl_error($handle));
                    self::assertContains(curl_getinfo($handle, CURLINFO_HTTP_CODE), [200, 302]);
                }
                $this->assertFed($tree, $single);
            } finally {
                foreach ($handles as $handle) curl_multi_remove_handle($multi, $handle);
                curl_multi_close($multi);
                unlink($firstJar);
                self::db()->query('DROP TRIGGER IF EXISTS food_delay');
            }
        }
    }

    public function testRealCollectiveRewardFailureRollsBackAndCanRetry(): void
    {
        foreach ([false,true] as $tree) foreach ([false,true] as $single) {
            $path=$this->prepare($tree,$single);
            $before=$this->snapshot();
            self::assertTrue(self::db()->query("CREATE TRIGGER food_reward_failure BEFORE INSERT ON kolhoz_collective_rating FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"),self::db()->error);
            try {
                self::assertSame(500,$this->get($path,false)['code']);
                self::assertSame($before,$this->snapshot());
            } finally {
                self::assertTrue(self::db()->query('DROP TRIGGER food_reward_failure'));
            }
            self::assertSame(200,$this->get($path)['code']);
            $this->assertFed($tree,$single);
        }
    }

    public function testCurrentRightsAndForeignObjectsDoNotConsumeFood(): void
    {
        foreach ([false,true] as $tree) foreach ([false,true] as $single) {
            foreach (['level','owner','stock','tech'] as $failure) {
                if ($single && $failure==='tech') continue;
                $path=$this->prepare($tree,$single);
                if ($failure==='level') $this->setUser('t_novice',['level'=>1]);
                if ($failure==='tech') $this->setUser('t_novice',['fooder'=>-1]);
                if ($failure==='owner') {
                    $this->dbExec("UPDATE `$this->table` SET id_user=4 WHERE id_user=2 AND id_pet!=0 AND time=0");
                    $this->dbExec("INSERT INTO `$this->table` (id_user) VALUES (2),(2)");
                }
                if ($failure==='stock') $this->dbExec('UPDATE kolhoz_warehouse SET id_user=4 WHERE id=?',[$this->stock]);
                $before=$this->snapshot();
                self::assertSame(200,$this->get($path)['code']);
                self::assertSame($before,$this->snapshot());
            }
        }
    }
}
