<?php
require_once __DIR__ . '/../../inc/db.php';

final class ArenaShopTest extends \PHPUnit\Framework\TestCase
{
    private string $savedRubies;
    private array $savedWarehouse;

    protected function setUp(): void
    {
        $this->assertNotFalse(db_connect(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME));
        $this->savedRubies = (string)db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id` = 3');
        $result = db_query('SELECT `id`,`id_user`,`id_plant`,`count`,`arena`,`fish`,`shop` FROM `kolhoz_warehouse` WHERE `id_user` = 3 AND `id_plant` = 5 AND `arena` = \'0\'');
        $this->savedWarehouse = [];
        while ($row = db_fetch_assoc($result)) $this->savedWarehouse[] = $row;
        db_exec('DELETE FROM `kolhoz_warehouse` WHERE `id_user` = 3 AND `id_plant` = 5 AND `arena` = \'0\'');
        db_exec('UPDATE `kolhoz_user` SET `rubies` = 100000 WHERE `id` = 3');
    }

    protected function tearDown(): void
    {
        db_exec('DELETE FROM `kolhoz_warehouse` WHERE `id_user` = 3 AND `id_plant` = 5 AND `arena` = \'0\'');
        foreach ($this->savedWarehouse as $row) {
            db_exec('INSERT INTO `kolhoz_warehouse` (`id`, `id_user`, `id_plant`, `count`, `arena`, `fish`, `shop`) VALUES (?, ?, ?, ?, ?, ?, ?)', array_values($row));
        }
        db_exec('UPDATE `kolhoz_user` SET `rubies` = ? WHERE `id` = 3', [$this->savedRubies]);
    }

    private function buy(?int $newBalance = null): void
    {
        $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../Support/arena/shop.php');
        if ($newBalance !== null) $cmd .= ' ' . $newBalance;
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
    }

    public function testStaleBalanceDoesNotBuyVegetables(): void
    {
        $this->buy(1);
        $this->assertSame(1, (int)db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id` = 3'));
        $this->assertSame('0', (string)db_val('SELECT COUNT(*) FROM `kolhoz_warehouse` WHERE `id_user` = 3 AND `id_plant` = 5 AND `arena` = \'0\''));
    }

    public function testTwoPurchasesAccumulateVegetables(): void
    {
        $this->buy();
        $this->buy();
        $this->assertSame('600', (string)db_val('SELECT `count` FROM `kolhoz_warehouse` WHERE `id_user` = 3 AND `id_plant` = 5 AND `arena` = \'0\''));
        $this->assertSame('1', (string)db_val('SELECT `shop` FROM `kolhoz_warehouse` WHERE `id_user` = 3 AND `id_plant` = 5 AND `arena` = \'0\''));
        $price = 12 * ((int)date('h') + 1);
        $this->assertSame(100000 - 2 * $price, (int)db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id` = 3'));
    }
}
