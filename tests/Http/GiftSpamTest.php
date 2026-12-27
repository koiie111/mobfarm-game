<?php

final class GiftSpamTest extends HttpTestCase
{
    private int $gift;
    private int $category;
    private int $price;

    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['gardener'=>0,'trofim'=>0,'workman'=>0,'money'=>10000000]);
        $this->loginAs('t_mid');
        $gift=self::db()->query('SELECT id,id_cat,cena FROM kolhoz_gift WHERE cena > 0 ORDER BY id LIMIT 1')->fetch_assoc();
        self::assertNotNull($gift);
        $this->gift=(int)$gift['id']; $this->category=(int)$gift['id_cat']; $this->price=(int)$gift['cena'];
        $this->dbExec('DELETE FROM kolhoz_gifts WHERE id_kont=3');
        $this->dbExec('DELETE FROM kolhoz_blacklist WHERE id_user IN (3,4) AND id_ank IN (3,4)');
    }

    private function path(): string
    {
        return '?presents=4&do&cat='.$this->category.'&gift='.$this->gift.'&ok';
    }

    private function nonce(string $path): string
    {
        $form=$this->get(substr($path,0,-3),false)['body'];
        preg_match("~name=['\"]once['\"] value=['\"]([a-f0-9]{64})['\"]~",$form,$m);
        self::assertNotEmpty($m);
        return $m[1];
    }

    private function send(string $path, string $message): array
    {
        return $this->post($path,['msg'=>$message,'once'=>$this->nonce($path)],false);
    }

    private function giftCount(): int
    {
        return (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_gifts WHERE id_kont=3 AND id_user=4');
    }

    public function testReplayAndNewForm(): void
    {
        $path=$this->path(); $form=['msg'=>'hello','once'=>$this->nonce($path)];
        $before=(int)$this->user('t_mid')['money'];
        self::assertSame(200,$this->post($path,$form,false)['code']);
        self::assertSame(409,$this->post($path,$form,false)['code']);
        self::assertSame(1,$this->giftCount());
        self::assertSame($before-$this->price,(int)$this->user('t_mid')['money']);
        self::assertSame(200,$this->send($path,'second')['code']);
        self::assertSame(2,$this->giftCount());
        self::assertSame($before-2*$this->price,(int)$this->user('t_mid')['money']);
    }

    public function testSqlFailureRollsBackChargeGiftAndClaim(): void
    {
        $path=$this->path(); $nonce=$this->nonce($path); $form=['msg'=>'rollback','once'=>$nonce];
        $before=$this->user('t_mid')['money'];
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_reject_gift BEFORE INSERT ON kolhoz_gifts FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic failure'"));
        try {
            self::assertSame(500,$this->post($path,$form,false)['code']);
            self::assertSame($before,$this->user('t_mid')['money']);
            self::assertSame(0,$this->giftCount());
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$nonce)]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_reject_gift'); }
        self::assertSame(200,$this->post($path,$form,false)['code']);
        self::assertSame(1,$this->giftCount());
        self::assertSame((int)$before-$this->price,(int)$this->user('t_mid')['money']);
    }

    public function testCannotRedirectTokenToAnotherRecipient(): void
    {
        $path=$this->path(); $form=['msg'=>'hello','once'=>$this->nonce($path)];
        $other=str_replace('presents=4','presents=2',$path);
        self::assertSame(409,$this->post($other,$form,false)['code']);
        self::assertSame(0,$this->giftCount());
        self::assertSame(200,$this->post($path,$form,false)['code']);
        self::assertSame(1,$this->giftCount());
    }

    public function testRecipientBlacklistStopsSendWithoutCharge(): void
    {
        $this->dbExec('INSERT INTO kolhoz_blacklist (id_user,id_ank,time) VALUES (4,3,?)',[time()]);
        $before=$this->user('t_mid')['money'];
        $nonce=$this->nonce($this->path());
        $r=$this->post($this->path(),['msg'=>'hello','once'=>$nonce],false);
        self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$nonce)]));
        self::assertSame(0,$this->giftCount());
        self::assertSame($before,$this->user('t_mid')['money']);
        self::assertStringContainsString('подар',mb_strtolower($r['body']));
    }

    public function testFiveAllowedThenBlockedAndExpires(): void
    {
        for ($i=0;$i<5;$i++) $this->send($this->path(),'test');
        self::assertSame(5,$this->giftCount());
        self::assertSame(10000000-5*$this->price,(int)$this->user('t_mid')['money']);
        $this->send($this->path(),'sixth');
        self::assertSame(5,$this->giftCount());
        self::assertSame(10000000-5*$this->price,(int)$this->user('t_mid')['money']);
        $this->dbExec('UPDATE kolhoz_gifts SET time=? WHERE id_kont=3 AND id_user=4',[time()-61]);
        $this->send($this->path(),'later');
        self::assertSame(6,$this->giftCount());
        self::assertSame(10000000-6*$this->price,(int)$this->user('t_mid')['money']);
    }
    public function testSenderBlacklistDoesNotBlockRecipient(): void
    {
        $this->dbExec('INSERT INTO kolhoz_blacklist (id_user,id_ank,time) VALUES (3,4,?)',[time()]);
        $this->send($this->path(),'hello');
        self::assertSame(1,$this->giftCount());
        self::assertSame(10000000-$this->price,(int)$this->user('t_mid')['money']);
    }

    public function testLimitIsScopedToRecipient(): void
    {
        for ($i=0;$i<5;$i++) $this->dbExec('INSERT INTO kolhoz_gifts (id_user,id_kont,id_gift,time,msg) VALUES (4,3,?,?,?)',[$this->gift,time(),'earlier']);
        $other='?presents=2&do&cat='.$this->category.'&gift='.$this->gift.'&ok';
        $this->send($other,'different recipient');
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_gifts WHERE id_kont=3 AND id_user=2'));
        self::assertSame(10000000-$this->price,(int)$this->user('t_mid')['money']);
    }

    public function testConcurrentSendsCannotPassLastSlotTwice(): void
    {
        for ($i=0;$i<4;$i++) $this->dbExec('INSERT INTO kolhoz_gifts (id_user,id_kont,id_gift,time,msg) VALUES (4,3,?,?,?)',[$this->gift,time(),'earlier']);
        $once1=$this->nonce($this->path()); $token1=$this->csrfToken(); $jar1=tempnam(sys_get_temp_dir(),'gift_'); copy($this->jar(),$jar1);
        $this->newSession(); $this->loginAs('t_mid'); $once2=$this->nonce($this->path()); $token2=$this->csrfToken();
        $db=self::db(); $db->begin_transaction(); $db->query('SELECT id FROM kolhoz_user WHERE id=3 FOR UPDATE');
        $first=curl_init(TEST_BASE.'/'.$this->path()); $second=curl_init(TEST_BASE.'/'.$this->path());
        foreach ([[$first,$jar1,$token1,$once1],[$second,$this->jar(),$token2,$once2]] as [$ch,$jar,$token,$once]) {
            curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$jar,CURLOPT_POST=>true,
                CURLOPT_POSTFIELDS=>http_build_query(['msg'=>'parallel','t'=>$token,'once'=>$once]),CURLOPT_TIMEOUT=>20]);
        }
        $multi=curl_multi_init(); curl_multi_add_handle($multi,$first); curl_multi_add_handle($multi,$second);
        try {
            $waiting=0; $deadline=microtime(true)+10;
            do {
                curl_multi_exec($multi,$running); $waiting=0;
                $rows=$db->query('SHOW FULL PROCESSLIST');
                while ($row=$rows->fetch_assoc()) {
                    $sql=$row['Info'] ?? '';
                    if (str_contains($sql,'UPDATE `kolhoz_user`') || (str_contains($sql,'FROM `kolhoz_user`') && str_contains($sql,'FOR UPDATE'))) $waiting++;
                }
                if ($waiting<2) usleep(50000);
            } while ($waiting<2 && $running && microtime(true)<$deadline);
            self::assertSame(2,$waiting,'Оба запроса должны ждать блокировку отправителя');
            $db->commit();
            do { curl_multi_exec($multi,$running); if ($running) curl_multi_select($multi,0.1); } while ($running);
            self::assertSame(5,$this->giftCount());
            self::assertSame(10000000-$this->price,(int)$this->user('t_mid')['money']);
        } finally {
            $db->rollback();
            foreach ([$first,$second] as $ch) curl_multi_remove_handle($multi,$ch);
            curl_multi_close($multi); unlink($jar1);
        }
    }

}
