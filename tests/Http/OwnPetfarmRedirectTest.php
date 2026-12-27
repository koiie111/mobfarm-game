<?php

final class OwnPetfarmRedirectTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>30, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_mid');
    }

    private function rawGet(string $path): array
    {
        $ch=curl_init(TEST_BASE.'/'.$path);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_COOKIEFILE=>$this->jar(),CURLOPT_COOKIEJAR=>$this->jar(),CURLOPT_TIMEOUT=>10]);
        $raw=curl_exec($ch);
        self::assertIsString($raw);
        return ['code'=>(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE),'raw'=>$raw];
    }

    public function testOwnLinkGoesToOwnPensWithoutRenderingForeignView(): void
    {
        $response=$this->rawGet('?upf=3');
        self::assertSame(302,$response['code']);
        self::assertMatchesRegularExpression('/^Location:\s*\/[^\s?]*\?mypetfarm\s*$/mi',$response['raw']);
        self::assertStringNotContainsString('/ Загоны</h1>',$response['raw']);
    }

    public function testOtherPlayerStillDisplaysTheirPens(): void
    {
        $response=$this->rawGet('?upf=4');
        self::assertSame(200,$response['code']);
        self::assertStringContainsString('t_rich',$response['raw']);
        self::assertStringContainsString('/ Загоны</h1>',$response['raw']);
    }
}
