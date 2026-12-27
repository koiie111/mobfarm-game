<?php

final class MissingRoutesTest extends HttpTestCase
{
    protected function setUp(): void { self::resetDb(); }

    public function testUnavailableRoutesReturn404WithoutChangingResources(): void
    {
        $this->setUser('t_mid', ['gardener'=>'0', 'trofim'=>'0', 'workman'=>'0']);
        $this->loginAs('t_mid');
        $before=$this->user('t_mid');
        foreach (['firms','iconupload','act%3Dsvad','kustatus','npet','skr','skr_pogreb','skr_sad','skr_prud','skr_zver','parol','kassa'] as $route) {
            $response=$this->get('?'.$route, false);
            self::assertSame(404, $response['code'], $route);
            self::assertStringContainsString('Раздел недоступен', $response['body'], $route);
        }
        $after=$this->user('t_mid');
        foreach (['money','rubies','rating'] as $field) self::assertSame($before[$field], $after[$field], $field);
    }

    public function testMissingProfilesDoNotFallBackToOwnFarm(): void
    {
        $this->setUser('t_mid', ['gardener' => '0', 'trofim' => '0', 'workman' => '0']);
        $this->loginAs('t_mid');
        foreach (['user','uf','upf','uo','uc','uw','ug','presents','perevod','communication','dostig'] as $key) {
            $response = $this->get('?'.$key.'=999999', false);
            self::assertSame(404, $response['code'], $key);
            self::assertStringNotContainsString('<h1>Грядки</h1>', $response['body'], $key);
        }
        self::assertSame(404, $this->get('?user%5B%5D=3', false)['code']);
    }

    public function testFirstUnavailableRouteStopsLaterPage(): void
    {
        $this->setUser('t_mid', ['gardener' => '0', 'trofim' => '0', 'workman' => '0']);
        $this->loginAs('t_mid');
        $response = $this->get('?firms&iconupload', false);
        self::assertSame(404, $response['code']);
        self::assertSame(1, substr_count($response['body'], 'Раздел недоступен.'));
        self::assertStringNotContainsString('<h1>Грядки</h1>', $response['body']);
    }

    public function testUnsupportedRouteKeepsEarlierPriorityForMixedKeys(): void
    {
        $this->loginAs('t_mid');
        $response=$this->get('?parol&friends', false);
        self::assertSame(404, $response['code']);
        self::assertStringContainsString('Раздел недоступен', $response['body']);
        self::assertStringNotContainsString('<h1>Друзья</h1>', $response['body']);
    }

    public function testMissingAdminRouteRemainsAdminOnly(): void
    {
        $this->loginAs('t_novice');
        $response=$this->get('?adminprivet', false);
        self::assertStringNotContainsString('Раздел недоступен', $response['body']);
        $this->newSession();
        $this->loginAs('t_admin');
        self::assertSame(404, $this->get('?adminprivet', false)['code']);
    }

    public function testMissingAdminSettingsPreservesAuthorization(): void
    {
        $this->loginAs('t_novice');
        self::assertSame(403, $this->get('?admin=setting', false)['code']);
        $this->newSession();
        $this->loginAs('t_admin');
        $response=$this->get('?admin=setting', false);
        self::assertSame(404, $response['code']);
        self::assertStringContainsString('Раздел недоступен', $response['body']);
    }

    public function testLegacyArenaMissingHandlersDoNotBreakMainArena(): void
    {
        $this->loginAs('t_novice');
        foreach (['ArenaLinkBoy','add_boy','go_boy','battle'] as $route) self::assertSame(404, $this->get('?'.$route, false)['code'], $route);
        $this->newSession();
        $this->loginAs('t_rich');
        $response=$this->get('?ArenaLinkBoy', false);
        self::assertSame(200, $response['code']);
        self::assertStringNotContainsString('Раздел недоступен', $response['body']);
    }
}
