<?php

final class UnavailableElysiumColorTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['elysium_open' => 1, 'gardener' => 0, 'trofim' => 0, 'workman' => 0]);
        $this->loginAs('t_mid');
    }

    public function testUnavailableColorPageReturns404WithoutChangingResources(): void
    {
        $before = array_intersect_key($this->user('t_mid'), array_flip(['money', 'rubies', 'euro', 'elysium_open']));
        $response = $this->get('?elysium&color_nick&ok&t='.$this->csrfToken(), false);
        self::assertSame(404, $response['code']);
        self::assertSame($before, array_intersect_key($this->user('t_mid'), $before));
        self::assertSame(200, $this->get('?elysium', false)['code']);
    }
}
