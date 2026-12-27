<?php
require_once __DIR__.'/../Support/FieldSoilLinks.php';
final class FieldSoilReplayTest extends HttpTestCase
{
    use FieldSoilLinks;
    private bool $cellar;
    private string $table;
    private string $suffix;
    private string $route;
    private int $soil;
    private int $id;

    private function prepare(bool $cellar, bool $single=false, string $money='200'): string
    {
        self::resetDb(); $this->newSession();
        $this->cellar=$cellar; $this->suffix=$cellar?'2':'';
        $this->table=$cellar?'kolhoz_polka2':'kolhoz_ground';
        $this->route=$cellar?'mycellar':'myfarm'; $s=$this->suffix;
        $this->soil=(int)$this->dbValue("SELECT MIN(id) FROM kolhoz_soil$s");
        $plant=(int)$this->dbValue("SELECT MIN(id) FROM kolhoz_plant$s");
        $this->dbExec("UPDATE kolhoz_soil$s SET cena=10,rating=2,level=1 WHERE id=?",[$this->soil]);
        $this->setUser('t_novice',['level'=>99,'expdouble'=>date('D',time()+3*86400),'money'=>$money,'rating'=>0,'agronom'=>0,'soiler'.$s=>1,'last_soil'.$s=>$this->soil,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->dbExec("DELETE FROM `$this->table` WHERE id_user=2");
        $future=time()+100000;
        $this->dbExec("INSERT INTO `$this->table` (id_user,id_plant$s,cultivator$s,soil$s,time,time_soil$s) VALUES
            (2,?,'1','0',?,0),(2,?,'1','0',?,0),(2,0,'0','0',0,0),(2,?,'1','1',?,0)",[$plant,$future,$plant,$future,$plant,$future]);
        $this->id=(int)$this->dbValue("SELECT MIN(id) FROM `$this->table` WHERE id_user=2");
        $this->loginAs('t_novice');
        return $this->link('?'.$this->route,$single?'soil'.$s.'='.$this->id.'&select='.$this->soil:'soil_all'.$s);
    }
    private function link(string $page, string $action): string
    {
        if ($page==='?mycellar') return $this->fieldSoilLink(true,strtok($action,'&'),$this->soil);
        $body=$this->get($page,false)['body'];
        preg_match('~href=[\'"]('.preg_quote('?'.$this->route.'&'.$action,'~').'&t=[a-f0-9]{64}&once=[a-f0-9]{64})[\'"]~',$body,$m);
        self::assertNotEmpty($m,'Действие удобрения должно содержать nonce: '.$action);
        return $m[1];
    }
    private function rows(): array
    {
        return self::db()->query("SELECT * FROM `$this->table` WHERE id_user=2 ORDER BY id")->fetch_all(MYSQLI_ASSOC);
    }
    private function claim(string $path): int
    {
        parse_str(parse_url($path,PHP_URL_QUERY),$p);
        return (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$p['once'])]);
    }
    public function testReplayNewCycleAndInvalidRequests(): void
    {
        foreach ([false,true] as $cellar) foreach ([false,true] as $single) {
            $path=$this->prepare($cellar,$single); $s=$this->suffix;
            self::assertSame(403,$this->get(preg_replace('/&t=[a-f0-9]{64}/','',$path),false)['code']);
            self::assertSame(409,$this->get(preg_replace('/&once=[a-f0-9]{64}/','',$path),false)['code']);
            self::assertSame(400,$this->get($path.'&water_all'.$s,false)['code']);
            $foreign=str_replace('?'.$this->route.'&','?'.($cellar?'myfarm':'mycellar').'&',$path);
            $foreign=str_replace('&'.($single?'soil'.$s.'=':'soil_all'.$s.'&'),'&'.($single?'soil'.($cellar?'':'2').'=':'soil_all'.($cellar?'':'2').'&'),$foreign);
            self::assertSame(409,$this->get($foreign,false)['code']);
            if ($single) self::assertSame(409,$this->get(str_replace('soil'.$s.'='.$this->id.'&','soil'.$s.'='.($this->id+1).'&',$path),false)['code']);
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame($single?'190':'180',$this->user('t_novice')['money']);
            self::assertSame(1,$this->claim($path));
            $this->dbExec("UPDATE `$this->table` SET soil$s='0',time=? WHERE id_user=2 AND id_plant$s!=0",[time()+100000]);
            $before=$this->rows(); $user=$this->user('t_novice');
            self::assertSame(409,$this->get($path,false)['code']);
            self::assertSame($before,$this->rows());
            self::assertSame($user['money'],$this->user('t_novice')['money']);
            self::assertSame($user['rating'],$this->user('t_novice')['rating']);
            $fresh=$this->link('?'.$this->route,$single?'soil'.$s.'='.$this->id.'&select='.$this->soil:'soil_all'.$s);
            self::assertSame(200,$this->get($fresh,false)['code']);
            $this->dbExec("DELETE FROM `$this->table` WHERE id_user=2");
            self::assertSame(409,$this->get($path,false)['code']);
            self::assertSame([], $this->rows());
        }
    }
    public function testFailureAndInsufficientFundsRestoreClaimAndRefill(): void
    {
        foreach ([false,true] as $cellar) foreach ([false,true] as $single) foreach (['money','sql','level','empty'] as $failure) {
            $path=$this->prepare($cellar,$single,$failure==='money'?'9.125':'200');
            $this->dbExec("DELETE FROM `$this->table` WHERE id_user=2 AND id!=?",[$this->id]);
            if ($failure==='level') $this->dbExec("UPDATE kolhoz_soil$this->suffix SET level=100 WHERE id=?",[$this->soil]);
            if ($failure==='empty') $this->dbExec("UPDATE `$this->table` SET soil$this->suffix='1' WHERE id_user=2");
            if ($failure==='sql') self::assertTrue(self::db()->query("CREATE TRIGGER soil_http_failure BEFORE UPDATE ON `$this->table` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
            $before=$this->rows(); $user=$this->user('t_novice');
            try {
                self::assertSame($failure==='sql'?500:200,$this->get($path,false)['code']);
                self::assertSame($before,$this->rows());
                self::assertSame($user['money'],$this->user('t_novice')['money']);
                self::assertSame($user['rating'],$this->user('t_novice')['rating']);
                self::assertSame(0,$this->claim($path));
            } finally { self::db()->query('DROP TRIGGER IF EXISTS soil_http_failure'); }
            $this->setUser('t_novice',['money'=>200]);
            $this->dbExec("UPDATE kolhoz_soil$this->suffix SET level=1 WHERE id=?",[$this->soil]);
            $this->dbExec("UPDATE `$this->table` SET soil$this->suffix='0' WHERE id_user=2");
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame('190',$this->user('t_novice')['money']);
            self::assertSame($cellar?4:1,count($this->rows()));
            self::assertSame(1,$this->claim($path));
        }
    }
    public function testChoicesAndPreflight(): void
    {
        foreach ([false,true] as $cellar) foreach (['soil_all','change_soil'] as $action) {
            $this->prepare($cellar); $s=$this->suffix; $a=$action.$s;
            $this->setUser('t_novice',['last_soil'.$s=>0]);
            $path=$this->link('?'.$this->route.'&'.$a,$a.'&select='.$this->soil);
            $foreign=str_replace('&'.$a.'&','&'.($action==='soil_all'?'change_soil':'soil_all').$s.'&',$path);
            self::assertSame(409,$this->get($foreign,false)['code']);
            $this->dbExec("DELETE FROM `$this->table` WHERE id_user=2 AND id!=?",[$this->id]);
            self::assertSame(403,$this->get(preg_replace('/&t=[a-f0-9]{64}/','',$path),false)['code']);
            self::assertSame(409,$this->get(preg_replace('/&once=[a-f0-9]{64}/','',$path),false)['code']);
            self::assertSame(409,$this->get(preg_replace('/&select=[0-9]+/','',$path),false)['code']);
            self::assertSame(1,count($this->rows()));
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame($this->soil,(int)$this->user('t_novice')['last_soil'.$s]);
            self::assertSame($action==='soil_all'?'190':'200',$this->user('t_novice')['money']);
            $this->setUser('t_novice',['last_soil'.$s=>0]);
            $this->dbExec("DELETE FROM `$this->table` WHERE id_user=2");
            self::assertSame(409,$this->get($path,false)['code']);
            self::assertSame(0,(int)$this->user('t_novice')['last_soil'.$s]);
            self::assertSame([],$this->rows());
        }
    }
    public function testChoiceRollbackAndCurrentRights(): void
    {
        foreach ([false,true] as $cellar) foreach (['soil_all','change_soil'] as $action) {
            $this->prepare($cellar); $s=$this->suffix; $a=$action.$s;
            $this->setUser('t_novice',['last_soil'.$s=>0]);
            $path=$this->link('?'.$this->route.'&'.$a,$a.'&select='.$this->soil);
            $this->dbExec("DELETE FROM `$this->table` WHERE id_user=2 AND id!=?",[$this->id]);
            $this->dbExec("UPDATE kolhoz_soil$s SET level=100 WHERE id=?",[$this->soil]);
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame(0,$this->claim($path));
            self::assertSame(0,(int)$this->user('t_novice')['last_soil'.$s]);
            self::assertSame(1,count($this->rows()));
            $this->dbExec("UPDATE kolhoz_soil$s SET level=1 WHERE id=?",[$this->soil]);
            self::assertTrue(self::db()->query("CREATE TRIGGER soil_choice_failure BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.last_soil$s != OLD.last_soil$s THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END"));
            try {
                self::assertSame(500,$this->get($path,false)['code']);
                self::assertSame(0,$this->claim($path));
                self::assertSame(0,(int)$this->user('t_novice')['last_soil'.$s]);
                self::assertSame(1,count($this->rows()));
            } finally { self::db()->query('DROP TRIGGER IF EXISTS soil_choice_failure'); }
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame(1,$this->claim($path));
            self::assertSame($this->soil,(int)$this->user('t_novice')['last_soil'.$s]);
        }
    }
    public function testIndependentSessionsDoNotDoubleCharge(): void
    {
        foreach ([false,true] as $cellar) foreach ([false,true] as $single) {
            $first=$this->prepare($cellar,$single);
            $jar=tempnam(sys_get_temp_dir(),'soil-http-'); copy($this->jar(),$jar);
            $this->newSession(); $this->loginAs('t_novice');
            $second=$this->link('?'.$this->route,$single?'soil'.$this->suffix.'='.$this->id.'&select='.$this->soil:'soil_all'.$this->suffix);
            $user=$this->user('t_novice'); $multi=curl_multi_init(); $handles=[];
            try {
                foreach ([[$first,$jar],[$second,$this->jar()]] as [$path,$cookies]) {
                    $curl=curl_init(TEST_BASE.'/'.$path);
                    curl_setopt_array($curl,[CURLOPT_COOKIEFILE=>$cookies,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15]);
                    curl_multi_add_handle($multi,$curl); $handles[]=$curl;
                }
                do { self::assertSame(CURLM_OK,curl_multi_exec($multi,$running)); if ($running) curl_multi_select($multi,0.1); } while ($running);
                foreach ($handles as $curl) self::assertContains(curl_getinfo($curl,CURLINFO_HTTP_CODE),[200,302]);
            } finally {
                foreach ($handles as $curl) { curl_multi_remove_handle($multi,$curl); unset($curl); }
                curl_multi_close($multi); unlink($jar);
            }
            self::assertSame($single?'190':'180',$this->user('t_novice')['money']);
            self::assertSame($single?1:2,(int)$this->user('t_novice')['agronom']);
            self::assertEqualsWithDelta($cellar?($single?2:4):($single?2.2:4.4),(float)$this->user('t_novice')['rating']-(float)$user['rating'],0.000001);
        }
    }
}
