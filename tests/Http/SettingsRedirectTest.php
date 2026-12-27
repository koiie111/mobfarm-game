<?php

final class SettingsRedirectTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['verh'=>0,'polosa'=>0,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_mid');
    }

    private function rawGet(string $path): int
    {
        $ch=curl_init(TEST_BASE.'/'.$path);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_COOKIEFILE=>$this->jar(),CURLOPT_COOKIEJAR=>$this->jar(),CURLOPT_TIMEOUT=>10]);
        self::assertIsString(curl_exec($ch));
        return (int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
    }

    public function testFirstToggleRedirectStopsSecondToggle(): void
    {
        self::assertSame(403,$this->rawGet('?settings&verh&polosa'));
        self::assertSame('0',(string)$this->user('t_mid')['verh']);
        self::assertSame('0',(string)$this->user('t_mid')['polosa']);
        $token=$this->csrfToken();
        self::assertSame(302,$this->rawGet('?settings&verh&polosa&t='.$token));
        self::assertSame('1',(string)$this->user('t_mid')['verh']);
        self::assertSame('0',(string)$this->user('t_mid')['polosa']);
        self::assertSame(302,$this->rawGet('?settings&polosa&t='.$token));
        self::assertSame('1',(string)$this->user('t_mid')['polosa']);
    }
}
