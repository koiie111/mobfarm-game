<?php
// ECO-03.03.04: удерживаем строку кассы, пока запрос уже использует старый снимок.

use PHPUnit\Framework\Attributes\DataProvider;

final class HelicopterConcurrencyTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['gardener' => 0, 'garden_time' => 0, 'workman' => 0, 'trofim' => 0]);
        $this->loginAs('t_mid');
    }

    private function confirmedHelicopterPath(int $type, string $action): string
    {
        $path = '?shop=helicopter&' . $type . '&' . $action;
        $page = $this->get($path);
        $this->assertSame(200, $page['code']);
        $this->assertSame(1, preg_match('/' . preg_quote($path, '/') . '&ok&t=([a-f0-9]{64})&once=([a-f0-9]{64})/', $this->decodedLinks($page['body']), $match));
        return $path . '&ok&t=' . $match[1] . '&once=' . $match[2];
    }

    public static function concurrentChanges(): array
    {
        return [
            'касса' => ['buy', 'cash'],
            'площадка' => ['buy', 'place'],
            'обмен' => ['obmen', 'exchange'],
        ];
    }

    #[DataProvider('concurrentChanges')]
    public function testConcurrentChangePreventsPurchase(string $action, string $change): void
    {
        self::db()->query("UPDATE `kolhoz_collective` SET `rubies` = 5000, `tehnika` = 0 WHERE `id` = 1");
        if ($action === 'buy') {
            self::db()->query("INSERT INTO `kolhoz_collective_heli` SET `id` = 1, `id_collective` = 1, `heli` = '0'");
        } else {
            self::db()->query("INSERT INTO `kolhoz_collective_heli` (`id`, `id_collective`, `heli`) VALUES (1,1,'1'),(2,1,'2'),(3,1,'3')");
        }
        $type = $action === 'buy' ? 1 : 4;
        $path = $this->confirmedHelicopterPath($type, $action);
        $db = self::db();
        $db->begin_transaction();
        $db->query('SELECT id FROM kolhoz_collective WHERE id = 1 FOR UPDATE');
        $ch = curl_init(TEST_BASE . '/' . $path);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $this->jar(), CURLOPT_TIMEOUT => 20]);
        $multi = curl_multi_init();
        curl_multi_add_handle($multi, $ch);
        try {
            $waiting = false;
            $deadline = microtime(true) + 10;
            do {
                curl_multi_exec($multi, $running);
                $result = $db->query('SHOW FULL PROCESSLIST');
                while ($row = $result->fetch_assoc()) {
                    $sql = $row['Info'] ?? '';
                    if (str_contains($sql, 'kolhoz_collective')
                        && (str_starts_with($sql, 'UPDATE ') || str_contains($sql, 'FOR UPDATE'))) {
                        $waiting = true;
                        break;
                    }
                }
                if (!$waiting) {
                    usleep(50000);
                }
            } while (!$waiting && $running && microtime(true) < $deadline);
            $this->assertTrue($waiting, 'Запрос не дождался блокировки кассы: ' . $db->error . ', running=' . $running . ', HTTP=' . curl_getinfo($ch, CURLINFO_HTTP_CODE));
            $mutation = match ($change) {
                'cash' => 'UPDATE kolhoz_collective SET rubies = 0 WHERE id = 1',
                'place' => "UPDATE kolhoz_collective_heli SET heli = '2' WHERE id = 1",
                'exchange' => "UPDATE kolhoz_collective_heli SET heli = '0' WHERE id = 3",
            };
            $this->assertTrue($db->query($mutation));
            $db->commit();
            do {
                curl_multi_exec($multi, $running);
                if ($running) {
                    curl_multi_select($multi, 0.1);
                }
            } while ($running);
            $this->assertSame(200, curl_getinfo($ch, CURLINFO_HTTP_CODE));
        } finally {
            $db->rollback();
            curl_multi_remove_handle($multi, $ch);
        }
        $this->assertSame($change === 'cash' ? '0' : '5000', (string)$this->dbValue('SELECT rubies FROM kolhoz_collective WHERE id = 1')); 
        $this->assertSame('0', (string)$this->dbValue('SELECT tehnika FROM kolhoz_collective WHERE id = 1'));
        $expected = match ($change) {
            'cash' => '0',
            'place' => '2',
            'exchange' => '1,2,0',
        };
        $this->assertSame($expected, (string)$this->dbValue('SELECT GROUP_CONCAT(heli ORDER BY id) FROM kolhoz_collective_heli'));
    }
    public function testMechanizationFailureRollsBackDebit(): void
    {
        // Переполнение INT прерывает покупку, включая предшествующее списание.
        self::db()->query('UPDATE `kolhoz_collective` SET `rubies` = 5000, `tehnika` = 2147483647 WHERE `id` = 1');
        self::db()->query("INSERT INTO `kolhoz_collective_heli` SET `id` = 1, `id_collective` = 1, `heli` = '0'");
        $response = $this->get($this->confirmedHelicopterPath(1, 'buy'), false);
        $this->assertSame(500, $response['code']);
        $this->assertStringContainsString('Что-то пошло не так', $response['body']);
        $this->assertSame('5000', (string)$this->dbValue('SELECT rubies FROM kolhoz_collective WHERE id = 1'));
        $this->assertSame('2147483647', (string)$this->dbValue('SELECT tehnika FROM kolhoz_collective WHERE id = 1'));
        $this->assertSame('0', (string)$this->dbValue('SELECT heli FROM kolhoz_collective_heli WHERE id = 1'));
    }

    public function testTwoPurchasesAccumulateMechanization(): void
    {
        require_once __DIR__ . '/../../inc/db.php';
        require_once __DIR__ . '/../../inc/lib/wallet.php';
        require_once __DIR__ . '/../../inc/lib/helicopter.php';
        self::db()->query('UPDATE `kolhoz_collective` SET `rubies` = 10000, `tehnika` = 0 WHERE `id` = 1');
        self::db()->query("INSERT INTO `kolhoz_collective_heli` (`id`, `id_collective`, `heli`) VALUES (1,1,'0'),(2,1,'0')");
        $previousDb = $GLOBALS['db'] ?? null;
        $previousMc = $GLOBALS['mc'] ?? null;
        $GLOBALS['db'] = self::db();
        $GLOBALS['mc'] = ['id' => 1, 'rubies' => 10000];
        try {
            $this->assertSame('ok', helicopter_purchase(1, 1));
            $this->assertSame('ok', helicopter_purchase(1, 2));
            $this->assertSame('0', (string)$this->dbValue('SELECT rubies FROM kolhoz_collective WHERE id = 1'));
            $this->assertSame('1000', (string)$this->dbValue('SELECT tehnika FROM kolhoz_collective WHERE id = 1'));
            $this->assertSame('1,2', (string)$this->dbValue('SELECT GROUP_CONCAT(heli ORDER BY id) FROM kolhoz_collective_heli'));
        } finally {
            $GLOBALS['db'] = $previousDb;
            $GLOBALS['mc'] = $previousMc;
        }
    }

}
