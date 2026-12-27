<?php
use PHPUnit\Framework\Attributes\DataProvider;

final class PasekaHiveReplayTest extends HttpTestCase
{
    private int $hive;
    protected function setUp(): void
    {
        self::resetDb();
        $now=time();
        $this->setUser('t_mid', ['level'=>40,'rating'=>0,'med'=>0,'rubies'=>1000,'paseka_time'=>$now+86400,
            'gardener'=>0,'trofim'=>0,'workman'=>0,'expdouble'=>date('D',$now+3*86400)]);
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user=3');
        $this->dbExec('DELETE FROM kolhoz_paseka_belts WHERE id_user=3');
        $this->dbExec('INSERT INTO kolhoz_paseka_belts (id_user) VALUES (3)');
        $this->hive=(int)$this->dbValue('SELECT id FROM kolhoz_paseka_belts WHERE id_user=3');
        $this->loginAs('t_mid');
    }
    public static function actions(): array { return [['product'],['acceleration'],['extraction']]; }
    private function prepare(string $action): void
    {
        $now=time();
        if ($action==='product') $this->dbExec('UPDATE kolhoz_paseka_belts SET product=0, acceleration=0, start_time=0, end_time=0 WHERE id=?',[$this->hive]);
        elseif ($action==='acceleration') $this->dbExec('UPDATE kolhoz_paseka_belts SET product=1, acceleration=0, start_time=?, end_time=? WHERE id=?',[$now-1000,$now+3600,$this->hive]);
        else $this->dbExec('UPDATE kolhoz_paseka_belts SET product=1, acceleration=0, start_time=?, end_time=? WHERE id=?',[$now-1000,$now-1,$this->hive]);
    }
    private function link(string $action): string
    {
        $body=$this->get('?paseka',false)['body'];
        preg_match('~href=[\'"](\?paseka&'.preg_quote($action,'~').'='.$this->hive.'&once=[a-f0-9]{64}&t=[a-f0-9]{64})[\'"]~',$body,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }
    #[DataProvider('actions')]
    public function testOldLinkCannotAffectNextCycle(string $action): void
    {
        $this->prepare($action);
        $path=$this->link($action);
        self::assertSame(200,$this->get($path,false)['code']);
        $this->prepare($action);
        $before=[$this->user('t_mid'),$this->dbValue('SELECT results FROM kolhoz_paseka_belts WHERE id=?',[$this->hive])];
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame($before,[$this->user('t_mid'),$this->dbValue('SELECT results FROM kolhoz_paseka_belts WHERE id=?',[$this->hive])]);
        self::assertSame(200,$this->get($this->link($action),false)['code']);
    }
    public function testFailedWriteRestoresTokenAndPayment(): void
    {
        $this->prepare('product');
        $path=$this->link('product');
        self::assertTrue(self::db()->query("CREATE TRIGGER test_hive_failure BEFORE UPDATE ON kolhoz_paseka_belts FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(1000,(int)$this->user('t_mid')['rubies']);
        } finally { self::db()->query('DROP TRIGGER IF EXISTS test_hive_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(800,(int)$this->user('t_mid')['rubies']);
    }
    public function testCompoundActionsAreRejectedBeforeMutation(): void
    {
        $this->prepare('product');
        $path=$this->link('product');
        self::assertSame(400,$this->get($path.'&extraction='.$this->hive,false)['code']);
        self::assertSame(1000,(int)$this->user('t_mid')['rubies']);
        self::assertSame(0,(int)$this->dbValue('SELECT product FROM kolhoz_paseka_belts WHERE id=?',[$this->hive]));
        self::assertSame(200,$this->get($path,false)['code']);
    }
    public function testConcurrentCopiesOfOneLinkChargeOnlyOnce(): void
    {
        $this->prepare('product');
        $path=$this->link('product');
        $jar=tempnam(sys_get_temp_dir(),'hive-session-');
        copy($this->jar(),$jar);
        $multi=curl_multi_init(); $handles=[];
        try {
            foreach ([$this->jar(),$jar] as $cookies) {
                $curl=curl_init(TEST_BASE.'/'.$path);
                curl_setopt_array($curl,[CURLOPT_COOKIEFILE=>$cookies,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15]);
                curl_multi_add_handle($multi,$curl); $handles[]=$curl;
            }
            do { self::assertSame(CURLM_OK,curl_multi_exec($multi,$running)); if ($running) curl_multi_select($multi,0.1); } while ($running);
            $codes=array_map(static fn($curl)=>curl_getinfo($curl,CURLINFO_HTTP_CODE),$handles);
            sort($codes); self::assertSame([302,409],$codes);
        } finally {
            foreach ($handles as $curl) { curl_multi_remove_handle($multi,$curl); unset($curl); }
            curl_multi_close($multi); unlink($jar);
        }
        self::assertSame(800,(int)$this->user('t_mid')['rubies']);
        self::assertSame(1,(int)$this->dbValue('SELECT product FROM kolhoz_paseka_belts WHERE id=?',[$this->hive]));
    }
}
