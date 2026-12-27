<?php
/** Приёмка штатных HTTP-ссылок; погреб без UI проверяется ManualWaterEconomyTest. */
final class WaterAcceptanceTest extends HttpTestCase
{
    private string $table;
    private string $route;
    private int $id;

    private function prepare(bool $pond): void
    {
        self::resetDb();
        $this->newSession();
        $this->table=$pond?'kolhoz_ground_f':'kolhoz_ground';
        $this->route=$pond?'f_myfarm':'myfarm';
        $this->setUser('t_novice',['level'=>99,'expdouble'=>date('D',time()+3*86400),'rating'=>0,'vodoley'=>0,'irregate'=>1,'irregate_f'=>1,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->dbExec("DELETE FROM `$this->table` WHERE id_user=2");
        $plant=(int)$this->dbValue($pond?'SELECT MIN(id) FROM kolhoz_fish':'SELECT MIN(id) FROM kolhoz_plant');
        $future=time()+100000;
        // Два готовых места, пустое, уже политое, созревшее, ожидающее подкормки и чужое.
        $this->dbExec("INSERT INTO `$this->table` (id_user,id_plant,cultivator,soil,time,time_water,time_soil) VALUES
            (2,?,'1','1',?,0,0),(2,?,'1','1',?,0,0),(2,0,'0','0',0,0,0),
            (2,?,'1','1',?,?,0),(2,?,'1','1',1,0,0),(2,?,'1','0',?,0,0),
            (3,?,'1','1',?,0,0)",[$plant,$future,$plant,$future,$plant,$future,$future,$plant,$plant,$future,$plant,$future]);
        $this->id=(int)$this->dbValue("SELECT MIN(id) FROM `$this->table` WHERE id_user=2");
        $this->loginAs('t_novice');
    }

    private function link(bool $single): string
    {
        $body=$this->get('?'.$this->route,false)['body'];
        $action=$single?'water='.$this->id:'water_all';
        preg_match('~href=[\'"]('.preg_quote('?'.$this->route.'&'.$action,'~').'&t=[a-f0-9]{64}&once=[a-f0-9]{64})[\'"]~',$body,$m);
        self::assertNotEmpty($m);
        return $m[1];
    }

    private function rows(): array
    {
        return self::db()->query("SELECT * FROM `$this->table` ORDER BY id")->fetch_all(MYSQLI_ASSOC);
    }

    private function claim(string $path): int
    {
        parse_str(parse_url($path,PHP_URL_QUERY),$params);
        return (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]);
    }

    public function testIndependentSessionsWaterOnlyTheEligibleSetOnce(): void
    {
        foreach ([false,true] as $pond) foreach ([false,true] as $single) {
            $this->prepare($pond);
            $first=$this->link($single);
            $jar=tempnam(sys_get_temp_dir(),'water-http-');
            self::assertTrue(copy($this->jar(),$jar));
            $this->newSession();
            $this->loginAs('t_novice');
            $second=$this->link($single);
            self::assertNotSame(file_get_contents($jar),file_get_contents($this->jar()));
            $before=$this->rows(); $user=$this->user('t_novice');
            $multi=curl_multi_init(); $handles=[];
            // Задержка первой записи даёт второму Apache-процессу войти в запрос.
            self::assertTrue(self::db()->query("CREATE TRIGGER water_accept_delay BEFORE UPDATE ON `$this->table` FOR EACH ROW DO SLEEP(0.2)"));
            try {
                foreach ([[$first,$jar],[$second,$this->jar()]] as [$path,$cookies]) {
                    $curl=curl_init(TEST_BASE.'/'.$path);
                    curl_setopt_array($curl,[CURLOPT_COOKIEFILE=>$cookies,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15]);
                    curl_multi_add_handle($multi,$curl); $handles[]=$curl;
                }
                do {
                    self::assertSame(CURLM_OK,curl_multi_exec($multi,$running));
                    if ($running) curl_multi_select($multi,0.1);
                } while ($running);
                foreach ($handles as $curl) {
                    self::assertSame('',curl_error($curl));
                    self::assertSame(302,curl_getinfo($curl,CURLINFO_HTTP_CODE));
                }
            } finally {
                foreach ($handles as $curl) { curl_multi_remove_handle($multi,$curl); unset($curl); }
                curl_multi_close($multi); unlink($jar);
                self::db()->query('DROP TRIGGER IF EXISTS water_accept_delay');
            }
            $after=$this->rows(); $changed=0;
            foreach ($before as $i=>$row) {
                if ((int)$row['id']===$this->id || (!$single && (int)$row['id']===$this->id+1)) {
                    $changed++;
                    self::assertGreaterThan(time(),(int)$after[$i]['time_water']);
                    self::assertSame($pond?960:60,(int)$row['time']-(int)$after[$i]['time']);
                    $row['time']=$after[$i]['time']; $row['time_water']=$after[$i]['time_water'];
                }
                self::assertSame($row,$after[$i]);
            }
            $now=$this->user('t_novice');
            self::assertSame($user['money'],$now['money']);
            self::assertSame($user['rubies'],$now['rubies']);
            self::assertSame($single||$pond?0:2,(int)$now['vodoley']);
            // Ороситель первого уровня добавляет 10% к базе 5.
            self::assertEqualsWithDelta(5.5*$changed,(float)$now['rating']-(float)$user['rating'],0.000001);
            self::assertSame(1,$this->claim($first)+$this->claim($second));

        }
    }

    public function testCellarIncludesUseIndependentSessionsAndOneClaim(): void
    {
        foreach ([false,true] as $single) {
            self::resetDb();
            $this->setUser('t_novice',['level'=>99,'rating'=>0,'cook_mas'=>0,'irregate'=>1]);
            $this->dbExec('DELETE FROM kolhoz_polka2 WHERE id_user=2');
            $this->dbExec("INSERT INTO kolhoz_polka2 (id_user,id_plant2,cultivator2,soil2,time,time_water2) VALUES
                (2,5,'1','1',?,0),(2,5,'1','1',?,0)",[time()+100000,time()+100000]);
            $id=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_polka2 WHERE id_user=2');
            $cmd=escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../Support/workers/cellar_water_concurrent.php').' '.($single?'single':'all').' '.$id;
            $workers=[]; $pipes=[]; $results=[];
            self::assertTrue(self::db()->query("CREATE TRIGGER water_accept_delay BEFORE UPDATE ON kolhoz_polka2 FOR EACH ROW DO SLEEP(0.2)"));
            try {
                for ($i=0;$i<2;$i++) {
                    $workers[$i]=proc_open($cmd,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes[$i]);
                    self::assertIsResource($workers[$i]);
                    stream_set_timeout($pipes[$i][1],15);
                }
                foreach ($pipes as $pipe) self::assertSame("ready\n",fgets($pipe[1]));
                foreach ($pipes as $pipe) { fwrite($pipe[0],"go\n"); fclose($pipe[0]); }
                foreach ($workers as $i=>$worker) {
                    $out=stream_get_contents($pipes[$i][1]); $err=stream_get_contents($pipes[$i][2]);
                    fclose($pipes[$i][1]); fclose($pipes[$i][2]);
                    self::assertSame(0,proc_close($worker),$err);
                    $results[]=json_decode($out,true,512,JSON_THROW_ON_ERROR);
                }
            } finally { self::db()->query('DROP TRIGGER IF EXISTS water_accept_delay'); }
            self::assertSame(1,array_sum(array_column($results,'claim')));
            self::assertSame(1,count(array_filter(array_column($results,'available'))));
            self::assertSame($single?1:2,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND time_water2>0'));
            self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
            self::assertSame($single?'5':'10',$this->user('t_novice')['rating']);
            self::assertSame($single?0:2,(int)$this->user('t_novice')['cook_mas']);
        }
    }

    public function testSqlFailureRestoresClaimRefillAndRetry(): void
    {
        foreach ([false,true] as $single) foreach (['ground','rating'] as $failure) {
            $this->prepare(true); $path=$this->link($single);
            $this->dbExec("DELETE FROM `$this->table` WHERE id_user=2 AND id!=?",[$this->id]);
            $before=$this->rows(); $user=$this->user('t_novice');
            $sql=$failure==='ground'
                ? "CREATE TRIGGER water_accept_fail BEFORE UPDATE ON `$this->table` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"
                : "CREATE TRIGGER water_accept_fail BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.rating != OLD.rating THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END";
            self::assertTrue(self::db()->query($sql));
            try {
                self::assertSame(500,$this->get($path,false)['code']);
                self::assertSame($before,$this->rows());
                self::assertSame($user['rating'],$this->user('t_novice')['rating']);
                self::assertSame($user['money'],$this->user('t_novice')['money']);
                self::assertSame(0,$this->claim($path));
            } finally { self::db()->query('DROP TRIGGER IF EXISTS water_accept_fail'); }
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame(4,(int)$this->dbValue("SELECT COUNT(*) FROM `$this->table` WHERE id_user=2"));
            self::assertSame(1,$this->claim($path));
            self::assertSame(1,(int)$this->dbValue("SELECT COUNT(*) FROM `$this->table` WHERE id_user=2 AND time_water>0"));
        }
    }
}
