<?php

use PHPUnit\Framework\Attributes\DataProvider;

final class UnavailableShopPagesTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', [
            'level' => 120, 'money' => 10000, 'rubies' => 10000, 'dog_time' => time() + 3600,
            'gardener' => 0, 'trofim' => 0, 'workman' => 0,
            'cultivator_sh' => 0, 'seeder_sh' => 0, 'harvester_sh' => 0, 'irregate_sh' => 0, 'soiler_sh' => 0,
        ]);
        $this->loginAs('t_mid');
    }

    #[DataProvider('unavailableShops')]
    public function testMissingPagesAndPaidVariantsCannotChangeResourcesOrEquipment(string $shop): void
    {
        $before = array_intersect_key($this->user('t_mid'), array_flip([
            'money','rubies','cultivator_sh','seeder_sh','harvester_sh','irregate_sh','soiler_sh',
        ]));
        $token = $this->csrfToken();
        foreach (['&level&ok&t='.$token, '', '&level'] as $action) {
                $response = $this->get('?shop='.$shop.$action, false);
                self::assertSame(404, $response['code'], $shop);
                self::assertSame($before, array_intersect_key($this->user('t_mid'), $before), $shop);
        }
        $shopPage = $this->get('?shop', false);
        self::assertSame(200, $shopPage['code']);
        self::assertStringNotContainsString('?shop='.$shop, $shopPage['body']);
        if ($shop === 'dog') {
            $tech = $this->get('?technics', false);
            self::assertStringNotContainsString('?shop=dog', $tech['body']);
        }
    }
    public static function unavailableShops(): array
    {
        return array_map(static fn($shop) => [$shop], ['dog', 'sh_cultivator', 'sh_seeder', 'sh_harvester', 'sh_irregate', 'sh_soiler']);
    }
}
