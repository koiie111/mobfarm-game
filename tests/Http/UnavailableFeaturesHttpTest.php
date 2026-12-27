<?php

final class UnavailableFeaturesHttpTest extends HttpTestCase
{
    public function testPaymentAndPromotionRoutesAreUnavailable(): void
    {
        $this->loginAs('t_mid');
        foreach (['payment', 'web', 'pok2', 'actions', 'stock'] as $route) {
            $page = $this->get('?' . $route);
            self::assertSame(404, $page['code'], $route);
            self::assertStringContainsString('Раздел недоступен.', $page['body']);
            self::assertStringNotContainsString('WebMoney', $page['body']);
        }
    }

    public function testAvailablePagesDoNotAdvertisePaymentOrPromotion(): void
    {
        $this->loginAs('t_mid');
        foreach (['myfarm', 'center', 'converter'] as $route) {
            $page = $this->get('?' . $route);
            self::assertSame(200, $page['code'], $route);
            self::assertStringNotContainsString('?payment', $page['body']);
            self::assertStringNotContainsString('?actions', $page['body']);
            self::assertStringNotContainsString('?stock', $page['body']);
        }
    }
}
