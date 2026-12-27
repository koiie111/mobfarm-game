<?php
// ECO-01: атомарные операции с балансом на фикстурной БД kolhoz_test.
// Игрок t_mid (id 3): значения колонок сохраняются в setUp и возвращаются в tearDown.

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../inc/db.php';
require_once __DIR__ . '/../../inc/lib/wallet.php';

final class WalletTest extends TestCase
{
    private const UID = 3;
    private array $saved = [];
    private array $savedCt = [];

    protected function setUp(): void
    {
        $this->assertNotFalse(db_connect(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME));
        $this->saved = db_row('SELECT `money`, `rubies`, `euro`, `zkl`, `almaz`, `rating` FROM `kolhoz_user` WHERE `id` = ?', [self::UID]);
        $this->assertNotNull($this->saved, 'нет тестового игрока 3');
        db_exec("INSERT INTO `kolhoz_collective` (`id`, `name`, `money`, `rubies`) VALUES (9001, 'wallet_test', 100, 50)");
        $GLOBALS['ku'] = ['id' => self::UID];
        unset($GLOBALS['ank'], $GLOBALS['mc']);
    }

    protected function tearDown(): void
    {
        $set = [];
        foreach ($this->saved as $col => $_) {
            $set[] = "`$col` = ?";
        }
        db_exec('UPDATE `kolhoz_user` SET ' . implode(', ', $set) . ' WHERE `id` = ?', [...array_values($this->saved), self::UID]);
        db_exec('DELETE FROM `kolhoz_collective` WHERE `id` = 9001');
        unset($GLOBALS['ku'], $GLOBALS['ank'], $GLOBALS['mc']);
    }

    private function set(string $cur, string $value): void
    {
        db_exec("UPDATE `kolhoz_user` SET `$cur` = ? WHERE `id` = ?", [$value, self::UID]);
    }

    private function get(string $cur): string
    {
        return test_amount(db_val("SELECT `$cur` FROM `kolhoz_user` WHERE `id` = ?", [self::UID]));
    }

    public function testSpendEnough(): void
    {
        $this->set('money', '100');
        $this->assertTrue(wallet_spend(self::UID, 'money', 40));
        $this->assertSame('60', $this->get('money'));
        $this->assertTrue(wallet_spend(self::UID, 'money', 60));
        $this->assertSame('0', $this->get('money'));
    }

    public function testSpendNotEnoughChangesNothing(): void
    {
        $this->set('rubies', '10');
        $this->assertFalse(wallet_spend(self::UID, 'rubies', 11));
        $this->assertSame('10', $this->get('rubies'));
    }

    public function testSpendFromEmptyAndZeroStrings(): void
    {
        db_exec('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `money` VARCHAR(70)) ENGINE=InnoDB');
        try {
            db_exec("INSERT INTO `kolhoz_user` VALUES (3, '')");
            $this->assertFalse(wallet_spend(self::UID, 'money', 1));
            $this->set('money', '0');
            $this->assertFalse(wallet_spend(self::UID, 'money', 1));
            $this->assertSame('0', $this->get('money'));
        } finally {
            db_exec('DROP TEMPORARY TABLE `kolhoz_user`');
        }
    }

    public function testExponentAndFloatLikeStrings(): void
    {
        $this->set('money', '1.0E+15');
        $this->assertTrue(wallet_spend(self::UID, 'money', 1));
        $this->assertSame('999999999999999', $this->get('money'));
        $this->set('money', '1.0');
        $this->assertTrue(wallet_spend(self::UID, 'money', 1));
        $this->assertSame('0', $this->get('money'));
    }

    public function testAddWritesPlainDigitsAndUnknownPlayer(): void
    {
        $this->set('money', '1000000000000000');
        wallet_add(self::UID, 'money', 5);
        $this->assertSame('1000000000000005', $this->get('money'));
        db_exec('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `money` VARCHAR(70)) ENGINE=InnoDB');
        try {
            db_exec("INSERT INTO `kolhoz_user` VALUES (3, '')");
            wallet_add(self::UID, 'money', 7);
            $this->assertSame('7', $this->get('money'));
        } finally {
            db_exec('DROP TEMPORARY TABLE `kolhoz_user`');
        }
        $this->assertFalse(wallet_spend(999999, 'money', 1));
    }

    public function testBigintAndIntColumns(): void
    {
        $this->set('euro', '5');
        $this->set('zkl', '2');
        $this->assertTrue(wallet_spend(self::UID, 'euro', 5));
        $this->assertFalse(wallet_spend(self::UID, 'zkl', 3));
        wallet_add(self::UID, 'almaz', 3);
        $this->assertSame('3', $this->get('almaz') === '' ? '0' : (string)((int)$this->get('almaz') - (int)$this->saved['almaz']));
    }

    public function testTwoAddsThenSpendInOneRequest(): void
    {
        $this->set('rating', '0');
        wallet_add(self::UID, 'rating', 10);
        wallet_add(self::UID, 'rating', 15);
        $this->assertTrue(wallet_spend(self::UID, 'rating', 20));
        $this->assertSame('5', $this->get('rating'));
    }

    public function testAdjustKeepsIntegerZerosAndFractions(): void
    {
        foreach ([
            ['100', 10, 1, '110', 110],
            ['0', 0, 1, '0', 0],
            ['100', '10.250000', 1, '110.25', 110.25],
            ['100', '10.25', -1, '89.75', 89.75],
            ['0', 110, -1, '-110', -110],
            ['0', '-10.5', -1, '10.5', 10.5],
        ] as [$initial, $delta, $sign, $expected, $returned]) {
            $this->set('rating', $initial);
            $GLOBALS['ku'] = ['id' => self::UID, 'rating' => $initial];
            $this->assertSame($returned, wallet_adjust(self::UID, 'rating', $delta, $sign));
            $this->assertSame($expected, $this->get('rating'));
            $this->assertSame($expected, $GLOBALS['ku']['rating']);
        }
    }

    public function testAdjustAccumulatesAndSubtractsWithoutLosingZeros(): void
    {
        $this->set('rating', '100');
        $this->assertSame(110, wallet_adjust(self::UID, 'rating', 10));
        $this->assertSame(110.25, wallet_adjust(self::UID, 'rating', '0.250000'));
        $this->assertSame(110, wallet_adjust(self::UID, 'rating', '0.25', -1));
        $this->assertSame('110', $this->get('rating'));
    }

    public function testSnapshotIsRefreshed(): void
    {
        $this->set('money', '50');
        $GLOBALS['ku'] = ['id' => self::UID, 'money' => '50'];
        wallet_add(self::UID, 'money', 25);
        $this->assertSame('75', test_amount($GLOBALS['ku']['money']));
        wallet_spend(self::UID, 'money', 5);
        $this->assertSame('70', test_amount($GLOBALS['ku']['money']));
        $this->set('money', '1');
        $ku = ['id' => self::UID, 'money' => '999'];
        wallet_refresh($ku);
        $this->assertSame('1', test_amount($ku['money']));
    }

    public function testInvalidArguments(): void
    {
        foreach ([
            fn() => wallet_spend(self::UID, 'id', 1),
            fn() => wallet_spend(self::UID, 'money` = 0, `rubies', 1),
            fn() => wallet_add(self::UID, 'password', 1),
            fn() => wallet_spend(self::UID, 'money', 0),
            fn() => wallet_spend(self::UID, 'money', -5),
            fn() => wallet_add(self::UID, 'money', -1),
            fn() => ct_wallet_add(9001, 'level', 1),
        ] as $call) {
            try {
                $call();
                $this->fail('ожидалось исключение');
            } catch (InvalidArgumentException $e) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testCollectiveCash(): void
    {
        $GLOBALS['mc'] = ['id' => 9001, 'money' => '100'];
        $this->assertTrue(ct_wallet_spend(9001, 'money', 60));
        $this->assertSame('40', test_amount($GLOBALS['mc']['money']));
        $this->assertFalse(ct_wallet_spend(9001, 'money', 41));
        ct_wallet_add(9001, 'rubies', 5);
        $this->assertSame('55', (string)db_val('SELECT `rubies` FROM `kolhoz_collective` WHERE `id` = 9001'));
        $this->assertSame('40', (string)db_val('SELECT `money` FROM `kolhoz_collective` WHERE `id` = 9001'));
    }

    public function testParallelSpendOnlyOneWins(): void
    {
        $this->set('money', '100');
        $start = microtime(true) + 1.0;
        $procs = [];
        for ($i = 0; $i < 8; $i++) {
            $cmd = [PHP_BINARY, __DIR__ . '/../Support/wallet_spend_worker.php', (string)self::UID, 'money', '100', (string)$start];
            $procs[] = proc_open($cmd, [1 => ['pipe', 'w']], $pipes);
            $outs[] = $pipes[1];
        }
        $wins = 0;
        foreach ($procs as $i => $p) {
            $wins += (int)stream_get_contents($outs[$i]);
            proc_close($p);
        }
        $this->assertSame(1, $wins);
        $this->assertSame('0', $this->get('money'));
    }
}
