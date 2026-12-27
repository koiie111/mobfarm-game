<?php
// ECO-03.03.03: кошелёк отклонил покупку, хотя снимок до параллельного запроса показывал достаточно средств.

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ShopStaleBalanceTest extends TestCase
{
    public static function purchases(): array
    {
        $shops = ['flowerbed', 'fooder2', 'conveyor2', 'sponder', 'catchfish',
            'cultivator', 'cultivator2', 'seeder', 'seeder2', 'harvester', 'harvester2',
            'irregate', 'soiler', 'conveyor', 'fooder', 'f_cultivator', 'f_seeder',
            'f_harvester', 'f_irregate', 'f_soiler', 'workman', 'trofim', 'gardener'];
        return array_combine($shops, array_map(static fn($shop) => [$shop], $shops));
    }

    #[DataProvider('purchases')]
    public function testRejectedDebitDoesNotChangePurchase(string $shop): void
    {
        $script = __DIR__ . '/fixtures/shop_stale_balance.php';
        $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($shop);
        exec($command, $lines, $status);
        $this->assertSame(0, $status);
        $result = json_decode(implode("\n", $lines), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($result['before'], $result['after']);
        $this->assertGreaterThan(0, $result['shortage'], 'Обработчик должен проверить фактический остаток в SQL');
        $this->assertSame(302, $result['status']);
    }
    public static function unavailableShops(): array
    {
        return array_map(static fn($shop) => [$shop], ['inkubator', 'dog', 'sh_cultivator', 'sh_seeder', 'sh_harvester', 'sh_irregate', 'sh_soiler']);
    }

    #[DataProvider('unavailableShops')]
    public function testUnavailableShopDoesNotCharge(string $shop): void
    {
        $script = __DIR__ . '/fixtures/shop_stale_balance.php';
        $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($shop);
        exec($command, $lines, $status);
        $this->assertSame(0, $status);
        $result = json_decode(implode("\n", $lines), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(404, $result['status']);
        $this->assertSame($result['before'], $result['after']);
        $this->assertNull($result['shortage']);
    }

}
