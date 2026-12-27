<?php

final class UnavailableIncubatorTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', [
            'money' => 10000, 'rubies' => 1000, 'inkubator' => 3, 'seeder_f' => 0,
            'gardener' => 0, 'garden_time' => 0, 'trofim' => 0, 'trofim_time' => 0,
            'workman' => 0, 'workman_time' => 0,
        ]);
        $this->loginAs('t_mid');
    }

    public function testUnavailableRouteCannotChargeOrChangeEquipment(): void
    {
        $before = array_intersect_key($this->user('t_mid'), array_flip(['money', 'rubies', 'inkubator', 'seeder_f']));
        foreach (['?shop=inkubator&level&ok&t='.$this->csrfToken(), '?shop=inkubator', '?shop=inkubator&level', '?shop=inkubator&level&ok'] as $path) {
            $response = $this->get($path, false);
            self::assertSame($before, array_intersect_key($this->user('t_mid'), $before), 'Маршрут не должен менять баланс или технику');
            self::assertSame(404, $response['code'], 'Маршрут должен возвращать 404');
        }
    }

    public function testPondIncubatorRemainsVisibleAndPurchasable(): void
    {
        $shop = $this->get('?shop', false);
        self::assertStringContainsString('?shop=f_seeder', $shop['body']);
        self::assertStringNotContainsString('?shop=inkubator', $shop['body']);
        self::assertSame(200, $this->get('?shop=f_seeder', false)['code']);
        $page=$this->get('?shop=f_seeder&level',false)['body'];
        preg_match("~href=['\"](\\?shop=f_seeder&level&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        $this->get($match[1], false);
        self::assertSame(1, (int)$this->user('t_mid')['seeder_f']);
        self::assertSame(900, (int)$this->user('t_mid')['rubies']);
        self::assertSame(3, (int)$this->user('t_mid')['inkubator']);
    }
}
