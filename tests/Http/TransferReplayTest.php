<?php
use PHPUnit\Framework\Attributes\DataProvider;

final class TransferReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>125,'elysium_open'=>1,'money'=>1000,'rubies'=>1000,'zkl'=>1000,'euro'=>1000,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->setUser('t_rich',['money'=>100,'rubies'=>100,'zkl'=>100,'euro'=>100]);
        $this->loginAs('t_novice');
    }

    public static function currencies(): array
    {
        return [['perevod','money'],['perevod2','rubies'],['perevod3','zkl'],['perevod4','euro']];
    }

    private function form(string $route,int $recipient=4): array
    {
        $path='?'.$route.'='.$recipient;
        $page=$this->get($path,false);
        self::assertSame(200,$page['code']);
        preg_match("~name=['\\\"]once['\\\"] value=['\\\"]([a-f0-9]{64})['\\\"]~",$page['body'],$m);
        self::assertNotEmpty($m);
        return ['ok'=>1,'sum'=>10,'mdp'=>$this->csrfToken(),'t'=>$this->csrfToken(),'once'=>$m[1]];
    }

    #[DataProvider('currencies')]
    public function testReplayAndNewForm(string $route,string $currency): void
    {
        $form=$this->form($route);
        $before=(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail');
        self::assertSame(200,$this->postRaw('?'.$route.'=4',$form,false)['code']);
        self::assertSame(409,$this->postRaw('?'.$route.'=4',$form,false)['code']);
        self::assertSame($currency==='money' ? 989 : 990,(int)$this->user('t_novice')[$currency]);
        self::assertSame(110,(int)$this->user('t_rich')[$currency]);
        self::assertSame($before+2,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail'));
        self::assertSame(200,$this->postRaw('?'.$route.'=4',$this->form($route),false)['code']);
        self::assertSame($currency==='money' ? 978 : 980,(int)$this->user('t_novice')[$currency]);
        self::assertSame(120,(int)$this->user('t_rich')[$currency]);
        self::assertSame($before+4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail'));
    }

    public function testTokenCannotBeRedirectedToAnotherRecipient(): void
    {
        $form=$this->form('perevod2');
        $before=(int)$this->user('t_novice')['rubies'];
        self::assertSame(409,$this->postRaw('?perevod2=3',$form,false)['code']);
        self::assertSame($before,(int)$this->user('t_novice')['rubies']);
        self::assertSame(200,$this->postRaw('?perevod2=4',$form,false)['code']);
    }

    public function testMailFailureRollsBackBalancesAndClaim(): void
    {
        $form=$this->form('perevod');
        $before=(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_reject_mail BEFORE INSERT ON kolhoz_mail FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->postRaw('?perevod=4',$form,false)['code']);
            self::assertSame(1000,(int)$this->user('t_novice')['money']);
            self::assertSame(100,(int)$this->user('t_rich')['money']);
            self::assertSame($before,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail'));
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$form['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_reject_mail'); }
        self::assertSame(200,$this->postRaw('?perevod=4',$form,false)['code']);
        self::assertSame(989,(int)$this->user('t_novice')['money']);
        self::assertSame(110,(int)$this->user('t_rich')['money']);
    }

    public function testInvalidCsrfStillReturns403(): void
    {
        $form=$this->form('perevod2'); $form['t']='invalid';
        self::assertSame(403,$this->postRaw('?perevod2=4',$form,false)['code']);
        self::assertSame(1000,(int)$this->user('t_novice')['rubies']);
    }
}
