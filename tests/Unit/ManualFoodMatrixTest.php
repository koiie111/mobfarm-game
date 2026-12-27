<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ManualFoodMatrixTest extends TestCase
{
    private const NOW = 1700000000;

    private function runMatrix(array $config): array
    {
        $command = escapeshellarg(PHP_BINARY) . ' -d display_errors=stderr '
            . escapeshellarg(__DIR__ . '/../Support/workers/food_matrix.php') . ' '
            . escapeshellarg(base64_encode(json_encode($config, JSON_THROW_ON_ERROR)));
        exec($command, $output, $status);
        self::assertSame(0, $status);
        return json_decode(implode("\n", $output), true, 512, JSON_THROW_ON_ERROR);
    }

    public static function portions(): iterable
    {
        foreach (['pet', 'tree'] as $domain) {
            foreach ([false, true] as $single) {
                foreach ([0, 1, 2, 3, 4, 5, 6] as $stock) {
                    yield "$domain/$single/$stock" => [$domain, $single, $stock];
                }
            }
        }
    }

    #[DataProvider('portions')]
    public function testWholePortionsAndPartialSuccess(string $domain, bool $single, int $stock): void
    {
        $config = $this->config($domain, $single, $stock);
        $row = $this->runMatrix($config);
        $fed = min($single ? 1 : 2, intdiv($stock, 3));
        $expected = $row['before'];
        $expected['stocks'][0]['count'] = (string)($stock - 3 * $fed);
        $expected['users'][0]['rating'] = (1000 + 2 * $fed) . '.000000';
        $counter = $domain === 'tree' ? 'udob' : 'kormer';
        $expected['users'][0][$counter] = (string)(($domain === 'tree' ? 20 : 10) + ($domain === 'tree' || !$single ? $fed : 0));
        for ($i = 0; $i < $fed; $i++) {
            $expected['grounds'][$i]['time'] = (string)(self::NOW + 14400);
        }
        self::assertSame($expected, $row['after']);
        self::assertSame([2 * $fed, $fed < ($single ? 1 : 2)], $row['result']);
        self::assertFalse($row['exception']);
    }

    private function config(string $domain, bool $single, int $stock): array
    {
        return ['domain' => $domain, 'single' => $single,
            'grounds' => [[1,3,5,1,self::NOW], [2,3,5,1,self::NOW]],
            'stocks' => [[1,3,$stock]]];
    }

    public static function domains(): iterable
    {
        yield 'animals' => ['pet'];
        yield 'trees' => ['tree'];
    }

    #[DataProvider('domains')]
    public function testStockRowsCannotBeCombinedAndForeignStockIsUntouched(string $domain): void
    {
        $config = $this->config($domain, false, 1);
        $config['stocks'] = [[1,3,1], [2,3,2], [3,4,90]];
        $row = $this->runMatrix($config);
        self::assertSame($row['before'], $row['after']);
        self::assertSame([0,true], $row['result']);
        // Single выбирает конкретную строку, не подменяет её другим своим складом.
        $config['single'] = true;
        $config['stocks'][] = [4,3,6];
        foreach ([1, 3, 999] as $stockId) {
            $config['stockId'] = $stockId;
            $row = $this->runMatrix($config);
            self::assertSame($row['before'], $row['after']);
            self::assertSame([0,true], $row['result']);
        }
    }

    #[DataProvider('domains')]
    public function testMixedSetCapacityAndStockOrder(string $domain): void
    {
        $config = $this->config($domain, false, 66);
        $config['grounds'] = [
            [1,3,5,1,self::NOW + 14400], // Полный слот.
            [2,3,0,20,self::NOW], // Пустой слот.
            [3,4,5,20,self::NOW], // Чужой слот.
            [4,3,5,20,self::NOW - 100], // До двадцати порций, без оплаты просроченного времени.
            [5,3,5,1,self::NOW + 1], // Меньше четырёх часов свободной вместимости.
            [6,3,5,1,self::NOW],
        ];
        $config['stocks'] = [[1,3,4], [2,3,62], [3,4,90]];
        $row = $this->runMatrix($config);
        $expected = $row['before'];
        $expected['grounds'][3]['time'] = (string)(self::NOW + 20 * 14400);
        $expected['grounds'][5]['time'] = (string)(self::NOW + 14400);
        $expected['stocks'][0]['count'] = '1';
        $expected['stocks'][1]['count'] = '2';
        $expected['users'][0]['rating'] = '1042.000000';
        $expected['users'][0][$domain === 'tree' ? 'udob' : 'kormer'] = $domain === 'tree' ? '41' : '31';
        self::assertSame($expected, $row['after']);
        self::assertSame([42,false], $row['result']);
        // Двадцать порций оставляют 1+2 в разных строках: последний слот не кормится.
        $config['stocks'][1][2] = 59;
        $row = $this->runMatrix($config);
        $expected['stocks'][1]['count'] = '2';
        $expected['grounds'][5]['time'] = (string)self::NOW;
        $expected['users'][0]['rating'] = '1040.000000';
        $expected['users'][0][$domain === 'tree' ? 'udob' : 'kormer'] = $domain === 'tree' ? '40' : '30';
        self::assertSame($expected, $row['after']);
        self::assertSame([40,true], $row['result']);
    }

    #[DataProvider('domains')]
    public function testSingleCapacityAndOwnership(string $domain): void
    {
        foreach ([1,20] as $level) {
            foreach ([0,1,14400] as $free) {
                $config = $this->config($domain, true, 6);
                $config['grounds'][0] = [1,3,5,$level,self::NOW + $level * 14400 - $free];
                $row = $this->runMatrix($config);
                $fed = $free === 14400;
                self::assertSame([$fed ? 2 : 0,false], $row['result']);
                if (!$fed) self::assertSame($row['before'], $row['after']);
                else {
                    self::assertSame((string)(self::NOW + $level * 14400), $row['after']['grounds'][0]['time']);
                    self::assertSame('3', $row['after']['stocks'][0]['count']);
                    self::assertSame($row['before']['grounds'][1], $row['after']['grounds'][1]);
                }
            }
        }
        foreach ([[1,4,5,1,self::NOW], [1,3,0,1,self::NOW]] as $ground) {
            $config = $this->config($domain, true, 6);
            $config['grounds'][0] = $ground;
            $row = $this->runMatrix($config);
            self::assertSame([0,false], $row['result']);
            self::assertSame($row['before'], $row['after']);
        }
    }

    #[DataProvider('domains')]
    public function testFailureAfterFirstPortionRollsBackAndCanRetry(string $domain): void
    {
        foreach ([false,true] as $single) {
            foreach (['stock','rating'] as $failure) {
                $config = $this->config($domain, $single, 6);
                $config['failure'] = $failure;
                // Single не дойдёт до второй порции: отклоняем первое списание.
                if ($single && $failure === 'stock') $config['stocks'][0][2] = 3;
                $row = $this->runMatrix($config);
                self::assertTrue($row['exception']);
                self::assertSame($row['before'], $row['after']);
                self::assertSame([], $row['calls']);
                self::assertSame([$single ? 2 : 4,false], $row['retry']);
                unset($config['failure']);
                $success = $this->runMatrix($config);
                self::assertSame($success['after'], $row['retried']);
            }
        }
    }

    #[DataProvider('domains')]
    public function testCurrentHelperRightsKeepHistoricalDifference(string $domain): void
    {
        foreach ([-1,0,1] as $fooder) {
            $config = $this->config($domain, false, 6);
            $config['fooder'] = $fooder;
            $row = $this->runMatrix($config);
            $allowed = $domain === 'tree' ? $fooder >= 0 : $fooder > 0;
            self::assertSame([$allowed ? 4 : 0,false], $row['result']);
            if (!$allowed) self::assertSame($row['before'], $row['after']);
            $config['single'] = true;
            $row = $this->runMatrix($config);
            self::assertSame([2,false], $row['result']);
        }
    }
}
