<?php
final class PondSoilEconomyTest extends HttpTestCase
{
    private function prepare(string $balance='200', bool $single=false): string
    {
        self::resetDb();
        $soil=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_korm');
        $fish=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_fish');
        self::assertGreaterThan(0,$soil); self::assertGreaterThan(0,$fish);
        $this->dbExec('UPDATE kolhoz_korm SET cena=10, rating=2, level=1 WHERE id=?',[$soil]);
        $this->setUser('t_mid',['level'=>99,'money'=>$balance,'rating'=>0,'soiler_f'=>1,'last_soil_f'=>$soil,
            'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user=3');
        $future=time()+100000;
        $this->dbExec("INSERT INTO kolhoz_ground_f (id_user,id_plant,cultivator,soil,time,time_soil) VALUES
            (3,?,'1','0',?,0),(3,?,'1','0',?,0),(3,0,'0','0',0,0),(3,?,'1','1',?,0)",[$fish,$future,$fish,$future,$fish,$future]);
        $id=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_ground_f WHERE id_user=3');
        $this->loginAs('t_mid');
        $page=$this->get('?f_myfarm',false)['body'];
        $prefix='?f_myfarm&'.($single?'soil='.$id.'&select='.$soil:'soil_all');
        preg_match('~href=[\'"]('.preg_quote($prefix,'~').'&t=[a-f0-9]{64}&once=[a-f0-9]{64})[\'"]~',$page,$match);
        self::assertNotEmpty($match, 'Ссылка подкормки должна содержать одноразовый токен');
        return $match[1];
    }
    private function rows(): array
    {
        return self::db()->query('SELECT * FROM kolhoz_ground_f WHERE id_user=3 ORDER BY id')->fetch_all(MYSQLI_ASSOC);
    }
    public function testMixedSetCsrfAndCurrentCycleRepeat(): void
    {
        foreach ([false,true] as $single) {
            $path=$this->prepare('200',$single); $before=$this->user('t_mid');
            self::assertSame(403,$this->get(preg_replace('/&t=.*/','',$path),false)['code']);
            self::assertSame($before['money'],$this->user('t_mid')['money']);
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame($single?'190':'180',test_amount($this->user('t_mid')['money']));
            self::assertSame($single?2:3,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND soil='1'"));
            $after=$this->user('t_mid');
            self::assertSame(409,$this->get($path,false)['code']);
            self::assertSame($after['money'],$this->user('t_mid')['money']);
            self::assertSame($after['rating'],$this->user('t_mid')['rating']);
        }
    }
    public function testInsufficientTotalDoesNotPartiallyApply(): void
    {
        $path=$this->prepare('19.125'); $before=$this->user('t_mid'); $rows=$this->rows();
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame($rows,$this->rows());
        self::assertSame($before['money'],$this->user('t_mid')['money']);
        self::assertSame($before['rating'],$this->user('t_mid')['rating']);
    }
    public function testSqlFailureRollsBackAndAllowsRetry(): void
    {
        foreach ([false,true] as $single) {
            $path=$this->prepare('200',$single); $before=$this->user('t_mid'); $rows=$this->rows();
            parse_str(parse_url($path,PHP_URL_QUERY),$params);
            self::assertTrue(self::db()->query("CREATE TRIGGER eco04_pond_soil_failure BEFORE UPDATE ON kolhoz_ground_f FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
            try {
                self::assertSame(500,$this->get($path,false)['code']);
                self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
                self::assertSame($rows,$this->rows());
                self::assertSame($before['money'],$this->user('t_mid')['money']);
                self::assertSame($before['rating'],$this->user('t_mid')['rating']);
            } finally { self::db()->query('DROP TRIGGER IF EXISTS eco04_pond_soil_failure'); }
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame($single?'190':'180',test_amount($this->user('t_mid')['money']));
        }
    }
    public function testReplayCannotFeedNewCycleOrInitialize(): void
    {
        foreach ([false,true] as $single) {
            $path=$this->prepare('200',$single);
            self::assertSame(200,$this->get($path,false)['code']);
            $this->dbExec("UPDATE kolhoz_ground_f SET soil='0', time=? WHERE id_user=3 AND id_plant!=0",[time()+100000]);
            $rows=$this->rows(); $after=$this->user('t_mid');
            self::assertSame(409,$this->get($path,false)['code']);
            self::assertSame($rows,$this->rows());
            self::assertSame($after['money'],$this->user('t_mid')['money']);
            self::assertSame($after['rating'],$this->user('t_mid')['rating']);
            $page=$this->get('?f_myfarm',false)['body'];
            // Новая страница разрешает отдельное действие в новом цикле.
            preg_match('~href=[\'"](\?f_myfarm&'.($single?'soil=[0-9]+&select=[0-9]+':'soil_all').'&t=[a-f0-9]{64}&once=[a-f0-9]{64})[\'"]~',$page,$fresh);
            self::assertNotEmpty($fresh);
            self::assertSame(200,$this->get($fresh[1],false)['code']);
            $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user=3');
            self::assertSame(409,$this->get($path,false)['code']);
            self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3'));
        }
    }
    public function testInvalidRequestsCannotInitialize(): void
    {
        foreach ([false,true] as $single) {
            $path=$this->prepare('200',$single);
            $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user=3');
            self::assertSame(403,$this->get(preg_replace('/&t=[a-f0-9]{64}/','',$path),false)['code']);
            self::assertSame(409,$this->get(preg_replace('/&once=[a-f0-9]{64}/','',$path),false)['code']);
            self::assertSame(400,$this->get($path.'&water_all',false)['code']);
            self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3'));
        }
    }
    private function link(string $page, string $prefix): string
    {
        $body=$this->get($page,false)['body'];
        preg_match('~href=[\'"]('.preg_quote($prefix,'~').'&t=[a-f0-9]{64}&once=[a-f0-9]{64})[\'"]~',$body,$link);
        self::assertNotEmpty($link);
        return $link[1];
    }
    public function testChoicesAreScopedAndCannotReplayOrRefill(): void
    {
        foreach (['soil_all','change_soil'] as $action) {
            $this->prepare();
            $soil=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_korm');
            $this->setUser('t_mid',['last_soil_f'=>0]);
            $path=$this->link('?f_myfarm&'.$action,'?f_myfarm&'.$action.'&select='.$soil);
            $foreign=str_replace('&'.$action.'&','&'.($action==='soil_all'?'change_soil':'soil_all').'&',$path);
            self::assertSame(409,$this->get($foreign,false)['code']);
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame($soil,(int)$this->user('t_mid')['last_soil_f']);
            if ($action==='soil_all') self::assertSame('180',test_amount($this->user('t_mid')['money']));
            else self::assertSame('200',test_amount($this->user('t_mid')['money']));
            $this->setUser('t_mid',['last_soil_f'=>0]);
            $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user=3');
            self::assertSame(409,$this->get($path,false)['code']);
            self::assertSame(0,(int)$this->user('t_mid')['last_soil_f']);
            self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3'));
        }
    }
    public function testSingleChoiceIsBoundToPond(): void
    {
        $this->prepare();
        $soil=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_korm');
        $id=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_ground_f WHERE id_user=3');
        $path=$this->link('?f_myfarm&soil='.$id,'?f_myfarm&soil='.$id.'&select='.$soil);
        self::assertSame(409,$this->get(str_replace('soil='.$id.'&','soil='.($id+1).'&',$path),false)['code']);
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame('190',test_amount($this->user('t_mid')['money']));
    }
    public function testInsufficientFundsRestoreClaimAndInitialPonds(): void
    {
        foreach ([false,true] as $single) {
            $path=$this->prepare('0',$single);
            $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user=3 ORDER BY id DESC LIMIT 3');
            parse_str(parse_url($path,PHP_URL_QUERY),$params);
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3'));
            self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
            $this->setUser('t_mid',['money'=>200]);
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3'));
            self::assertSame('190',test_amount($this->user('t_mid')['money']));
            self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        }
    }
    #[\PHPUnit\Framework\Attributes\TestWith([false])]
    #[\PHPUnit\Framework\Attributes\TestWith([true])]
    public function testTwoIndependentSessionsFeedEachPlaceOnce(bool $bonus): void
    {
        foreach ([false,true] as $single) {
            $first=$this->prepare('200',$single);
            $this->setUser('t_mid', ['expdouble'=>test_bonus_day($bonus)]);
            $jar=tempnam(sys_get_temp_dir(),'pond-soil-');
            copy($this->jar(),$jar);
            $this->newSession(); $this->loginAs('t_mid');
            $prefix=preg_replace('/&t=.*/','',$first);
            $second=$this->link('?f_myfarm',$prefix);
            $before=$this->user('t_mid');
            $multi=curl_multi_init(); $handles=[];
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
                foreach ($handles as $curl) self::assertContains(curl_getinfo($curl,CURLINFO_HTTP_CODE),[200,302]);
            } finally {
                foreach ($handles as $curl) { curl_multi_remove_handle($multi,$curl); unset($curl); }
                curl_multi_close($multi); unlink($jar);
            }
            self::assertSame($single?'190':'180',test_amount($this->user('t_mid')['money']));
            self::assertSame($single?2:3,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND soil='1'"));
            // Отдельные сессии конкурируют за один и тот же набор, награда начислена один раз.
            self::assertEqualsWithDelta(($single?2.2:4.4)*($bonus?2:1),(float)$this->user('t_mid')['rating']-(float)$before['rating'],0.000001);
        }
    }
    public function testChoiceFailureRestoresClaimAndDoesNotInitialize(): void
    {
        foreach (['soil_all','change_soil'] as $action) {
            $this->prepare();
            $soil=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_korm');
            $this->setUser('t_mid',['last_soil_f'=>0]);
            $path=$this->link('?f_myfarm&'.$action,'?f_myfarm&'.$action.'&select='.$soil);
            parse_str(parse_url($path,PHP_URL_QUERY),$params);
            $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user=3 ORDER BY id DESC LIMIT 3');
            self::assertTrue(self::db()->query("CREATE TRIGGER pond_choice_failure BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.last_soil_f != OLD.last_soil_f THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END"));
            try {
                self::assertSame(500,$this->get($path,false)['code']);
                self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3'));
                self::assertSame(0,(int)$this->user('t_mid')['last_soil_f']);
                self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
            } finally { self::db()->query('DROP TRIGGER IF EXISTS pond_choice_failure'); }
            self::assertSame(403,$this->get(preg_replace('/&t=[a-f0-9]{64}/','',$path),false)['code']);
            self::assertSame(409,$this->get(preg_replace('/&once=[a-f0-9]{64}/','',$path),false)['code']);
            self::assertSame(409,$this->get(preg_replace('/&select=[0-9]+/','',$path),false)['code']);
            self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3'));
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame($soil,(int)$this->user('t_mid')['last_soil_f']);
        }
    }
}
