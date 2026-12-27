<?php

final class ArenaPurchaseOriginTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice', ['level'=>99, 'rubies'=>100000, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_novice');
    }

    private function action(): string
    {
        $page=$this->get('?bbp', false)['body'];
        preg_match("~href=['\"](\\?bbp&select=\\d+&page=\\d+&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~", $page, $match);
        self::assertNotEmpty($match);
        return $match[1];
    }

    private function checkPurchasedOrigin(?int $priorShop): void
    {
        $path=$this->action();
        parse_str((string)parse_url($path, PHP_URL_QUERY), $params);
        $plant=(int)$params['select'];
        $this->dbExec('DELETE FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=?', [$plant]);
        $this->dbExec('DELETE FROM zadaniy WHERE id_plant=?', [$plant]);
        $this->dbExec('INSERT INTO zadaniy (id_plant,level,count,priz) VALUES (?,1,2,1)', [$plant]);
        $this->setUser('t_novice', ['last_zadanie'=>$plant]);
        $this->dbExec("INSERT INTO kolhoz_warehouse (id_user,id_plant,count,arena,shop,fish) VALUES (2,?,777,'1',1,'0')", [$plant]);
        // Подтверждение задания открыто до покупки: его nonce действителен и не заменяет проверку происхождения.
        $this->dbExec("INSERT INTO kolhoz_warehouse (id_user,id_plant,count,arena,shop,fish) VALUES (2,?,2,'0',0,'0')", [$plant]);
        $temporaryStockId=self::db()->insert_id;
        $questPage=$this->get('?quest', false)['body'];
        preg_match("~href=['\"](\\?quest&gotovo(?:_all)?[^'\"]*)['\"]~", $questPage, $questMatch);
        self::assertNotEmpty($questMatch);
        $this->dbExec('DELETE FROM kolhoz_warehouse WHERE id=? AND id_user=2', [$temporaryStockId]);
        if ($priorShop !== null) {
            $this->dbExec("INSERT INTO kolhoz_warehouse (id_user,id_plant,count,arena,shop,fish) VALUES (2,?,50,'0',?,'0')", [$plant, $priorShop === -1 ? null : $priorShop]);
        }
        self::assertSame(200, $this->get($path, false)['code']);
        $row=self::db()->execute_query("SELECT `count`,shop FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=? AND arena='0'", [$plant])->fetch_assoc();
        self::assertSame($priorShop === null ? '300' : '350', test_amount($row['count']));
        self::assertSame('1', (string)$row['shop']);
        self::assertSame('777', test_amount($this->dbValue("SELECT count FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=? AND arena='1'", [$plant])));
        self::assertSame(409, $this->get($path, false)['code']);
        self::assertSame(0, (int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=? AND shop <> '1'", [$plant]));
        $page=$this->get('?quest', false)['body'];
        self::assertStringNotContainsString('Получить награду', $page);
        self::assertStringNotContainsString('Получить максимальную награду', $page);
        $balance=$this->user('t_novice')['rubies'];
        self::assertSame(200, $this->get($questMatch[1], false)['code']);
        self::assertSame($balance, $this->user('t_novice')['rubies']);
        self::assertSame($priorShop === null ? '300' : '350', test_amount($this->dbValue("SELECT count FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=? AND arena='0'", [$plant])));
    }

    public function testNewPurchaseHasPurchasedOrigin(): void { $this->checkPurchasedOrigin(null); }
    public function testPurchaseTaintsExistingHarvest(): void { $this->checkPurchasedOrigin(0); }
    public function testPurchaseTaintsUnknownOrigin(): void { $this->checkPurchasedOrigin(-1); }

    public function testFailedUpdateRollsBackOriginChargeAndClaim(): void
    {
        $path=$this->action(); parse_str((string)parse_url($path, PHP_URL_QUERY), $params);
        $plant=(int)$params['select'];
        $this->dbExec('DELETE FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=?', [$plant]);
        $this->dbExec("INSERT INTO kolhoz_warehouse (id_user,id_plant,count,arena,shop,fish) VALUES (2,?,50,'0',0,'0')", [$plant]);
        $this->dbExec('UPDATE kolhoz_plant SET money=100,count=1 WHERE id=?', [$plant]);
        $balance=$this->user('t_novice')['rubies'];
        self::assertTrue(self::db()->query("CREATE TRIGGER db11_origin_failure BEFORE UPDATE ON kolhoz_warehouse FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic failure'"));
        try {
            self::assertSame(500, $this->get($path, false)['code']);
            self::assertSame($balance, $this->user('t_novice')['rubies']);
            self::assertSame('0', (string)$this->dbValue("SELECT shop FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=? AND arena='0'", [$plant]));
            self::assertSame('50', test_amount($this->dbValue("SELECT count FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=? AND arena='0'", [$plant])));
            self::assertSame('0', (string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)', [hash('sha256', $params['once'])]));
        } finally {
            self::db()->query('DROP TRIGGER IF EXISTS db11_origin_failure');
        }
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertLessThan((float)$balance, (float)$this->user('t_novice')['rubies']);
        self::assertSame('1', (string)$this->dbValue("SELECT shop FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=? AND arena='0'", [$plant]));
        self::assertSame('350', test_amount($this->dbValue("SELECT count FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=? AND arena='0'", [$plant])));
    }

    public function testHarvestedStockIsEligibleForReward(): void
    {
        $path=$this->action(); parse_str((string)parse_url($path, PHP_URL_QUERY), $params);
        $plant=(int)$params['select'];
        $this->dbExec('DELETE FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=?', [$plant]);
        $this->dbExec('DELETE FROM zadaniy WHERE id_plant=?', [$plant]);
        $this->dbExec('INSERT INTO zadaniy (id_plant,level,count,priz) VALUES (?,1,2,1)', [$plant]);
        $this->dbExec("INSERT INTO kolhoz_warehouse (id_user,id_plant,count,arena,shop,fish) VALUES (2,?,2,'0',0,'0')", [$plant]);
        $this->setUser('t_novice', ['last_zadanie'=>$plant]);
        $page=$this->get('?quest', false)['body'];
        preg_match("~href=['\"](\\?quest&gotovo(?:_all)?[^'\"]*)['\"]~", $page, $match);
        self::assertNotEmpty($match);
        $before=(int)$this->user('t_novice')['rubies'];
        self::assertSame(200, $this->get($match[1], false)['code']);
        self::assertSame($before+1, (int)$this->user('t_novice')['rubies']);
        self::assertSame(0, (int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user=2 AND id_plant=? AND shop=0", [$plant]));
    }
}
