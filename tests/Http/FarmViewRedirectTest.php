<?php

use PHPUnit\Framework\Attributes\DataProvider;

final class FarmViewRedirectTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>99,'sv'=>0,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_mid');
    }

    public static function routes(): array
    {
        return [['myfarm','water','Грядки'],['mycellar','harvest2','Погреб'],
            ['f_myfarm','water','Пруды'],['mytreefarm','money','Сад'],['mypetfarm','money','Загоны']];
    }

    private function rawGet(string $path): array
    {
        $ch=curl_init(TEST_BASE.'/'.$path);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_COOKIEFILE=>$this->jar(),CURLOPT_COOKIEJAR=>$this->jar(),CURLOPT_TIMEOUT=>10]);
        $raw=curl_exec($ch); self::assertIsString($raw);
        return ['code'=>(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE),'raw'=>$raw];
    }

    #[DataProvider('routes')]
    public function testViewRedirectStopsRenderingAndDoesNotClaim(string $route,string $action,string $heading): void
    {
        $token=$this->csrfToken();
        $claimCount=(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE user_id=3');
        $user=$this->user('t_mid');
        self::assertSame(403,$this->rawGet('?'.$route.'=sv&'.$action.'=1&t=bad')['code']);
        self::assertSame(400,$this->rawGet('?'.$route.'=sv&'.$action.'=1&t='.$token)['code']);
        self::assertSame((string)$user['sv'],(string)$this->user('t_mid')['sv']);
        $collapsed=$this->rawGet('?'.$route.'=sv&t='.$token);
        self::assertSame(302,$collapsed['code']);
        self::assertStringNotContainsString('<h1>'.$heading.'</h1>',$collapsed['raw']);
        self::assertSame('1',(string)$this->user('t_mid')['sv']);
        $expanded=$this->rawGet('?'.$route.'=rv&t='.$token);
        self::assertSame(302,$expanded['code']);
        self::assertStringNotContainsString('<h1>'.$heading.'</h1>',$expanded['raw']);
        self::assertSame('0',(string)$this->user('t_mid')['sv']);
        self::assertSame($claimCount,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE user_id=3'));
        foreach (['money','rubies','rating'] as $field) self::assertSame((string)$user[$field],(string)$this->user('t_mid')[$field]);
    }
}
