<?php

final class HelicopterPurchaseReplayHttpTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['gardener' => 0, 'garden_time' => 0, 'workman' => 0, 'trofim' => 0]);
        $this->loginAs('t_mid');
        self::db()->query('UPDATE kolhoz_collective SET rubies = 100000, tehnika = 0 WHERE id = 1');
    }

    private function confirmation(int $type, string $action): string
    {
        $path = '?shop=helicopter&' . $type . '&' . $action;
        $page = $this->get($path);
        $this->assertSame(200, $page['code']);
        $this->assertSame(1, preg_match('/' . preg_quote($path, '/') . '&ok&t=([a-f0-9]{64})&once=([a-f0-9]{64})/', $this->decodedLinks($page['body']), $match));
        return $path . '&ok&t=' . $match[1] . '&once=' . $match[2];
    }

    public function testBuyRequiresANewConfirmationForAnotherSlot(): void
    {
        self::db()->query("INSERT INTO kolhoz_collective_heli (id,id_collective,heli) VALUES (1,1,'0'),(2,1,'0')");
        $path = $this->confirmation(1, 'buy');
        $this->assertSame(200, $this->get($path, false)['code']);
        $this->assertSame(409, $this->get($path, false)['code']);
        $this->assertSame('1,0', $this->dbValue('SELECT GROUP_CONCAT(heli ORDER BY id) FROM kolhoz_collective_heli'));
        $this->assertSame(95000, (int)$this->dbValue('SELECT rubies FROM kolhoz_collective WHERE id=1'));
        $this->assertSame(200, $this->get($this->confirmation(1, 'buy'), false)['code']);
        $this->assertSame('1,1', $this->dbValue('SELECT GROUP_CONCAT(heli ORDER BY id) FROM kolhoz_collective_heli'));
        $this->assertSame(90000, (int)$this->dbValue('SELECT rubies FROM kolhoz_collective WHERE id=1'));
    }

    public function testExchangeCannotReuseConfirmationForAnotherSet(): void
    {
        self::db()->query("INSERT INTO kolhoz_collective_heli (id,id_collective,heli) VALUES (1,1,'1'),(2,1,'2'),(3,1,'3'),(4,1,'1'),(5,1,'2'),(6,1,'3')");
        $path = $this->confirmation(4, 'obmen');
        $this->assertSame(200, $this->get($path, false)['code']);
        $this->assertSame(409, $this->get($path, false)['code']);
        $this->assertSame('4,0,0,1,2,3', $this->dbValue('SELECT GROUP_CONCAT(heli ORDER BY id) FROM kolhoz_collective_heli'));
        $this->assertSame(95000, (int)$this->dbValue('SELECT rubies FROM kolhoz_collective WHERE id=1'));
    }

    public function testLostChairmanRolePreventsPurchase(): void
    {
        self::db()->query("INSERT INTO kolhoz_collective_heli (id,id_collective,heli) VALUES (1,1,'0')");
        $path = $this->confirmation(1, 'buy');
        self::db()->query("UPDATE kolhoz_collective_user SET status = '2' WHERE id_collective = 1 AND id_user = (SELECT id FROM kolhoz_user WHERE nick = 't_mid')");
        $this->get($path, false);
        $this->assertSame('0', $this->dbValue('SELECT heli FROM kolhoz_collective_heli WHERE id=1'));
        $this->assertSame(100000, (int)$this->dbValue('SELECT rubies FROM kolhoz_collective WHERE id=1'));
    }

    public function testCompoundRequestFailsBeforeClaimOrMutation(): void
    {
        self::db()->query("INSERT INTO kolhoz_collective_heli (id,id_collective,heli) VALUES (1,1,'0')");
        $path = $this->confirmation(1, 'buy');
        $this->assertSame(400, $this->get($path . '&2', false)['code']);
        $this->assertSame(400, $this->get($path . '&obmen', false)['code']);
        $this->assertSame(403, $this->get('?shop=helicopter&1&2&buy&ok&t=wrong', false)['code']);
        $this->assertSame('0', $this->dbValue('SELECT heli FROM kolhoz_collective_heli WHERE id=1'));
        $this->assertSame(200, $this->get($path, false)['code']);
    }
}
