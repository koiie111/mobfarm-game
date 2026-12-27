<?php
// SEC-05.10: действия колхоза и кассы требуют токен сессии, подтверждения открываются без него.

use PHPUnit\Framework\Attributes\DataProvider;

final class CsrfGetCollectiveTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        // t_mid — председатель колхоза 1 (status 1), t_rich — рядовой колхозник (status 7).
        $this->setUser('t_mid', ['gardener' => 0, 'garden_time' => 0]);
        // Тесты вступления и выхода входят другим игроком в чистой сессии.
        if (!in_array($this->name(), ['testJoinCollective', 'testLeaveCollective', 'testCreateCollectiveSpendsRubiesOnce'], true)) {
            $this->loginAs('t_mid');
        }
    }

    private function ct(string $field): int
    {
        return (int)$this->dbValue("SELECT `$field` FROM kolhoz_collective WHERE id = 1");
    }

    /** Состояние, которое не должно меняться при отклонённом запросе. */
    private function state(): array
    {
        $ct = self::db()->query('SELECT * FROM kolhoz_collective WHERE id = 1')->fetch_assoc();
        $ku = self::db()->query('SELECT rubies, money FROM kolhoz_user WHERE nick IN (\'t_mid\', \'t_rich\', \'t_novice\') ORDER BY id')->fetch_all();
        return [$ct, $ku,
            self::db()->query('SELECT COUNT(*) FROM kolhoz_collective_heli')->fetch_row(),
            self::db()->query('SELECT COUNT(*) FROM kolhoz_collective_ahlist')->fetch_row(),
            self::db()->query('SELECT COUNT(*) FROM kolhoz_collective_user')->fetch_row(),
            self::db()->query('SELECT COUNT(*) FROM kolhoz_collective_club')->fetch_row(),
            self::db()->query('SELECT COUNT(*) FROM kolhoz_collective_chat')->fetch_row()];
    }

    /** Запрос без токена и с неверным токеном даёт 403 и ничего не меняет. */
    private function reject(string $path): void
    {
        $before = $this->state();
        foreach (['', '&t=wrong'] as $token) {
            $this->assertSame(403, $this->get($path . $token, false)['code'], $path);
            $this->assertSame($before, $this->state(), $path);
        }
    }

    private function token(): string
    {
        return '&t=' . $this->csrfToken();
    }

    private function assertLink(string $page, string $needle): void
    {
        $body = $this->get($page)['body'];
        $this->assertMatchesRegularExpression('/' . preg_quote($needle, '/') . '&t=[a-f0-9]{64}/', $this->decodedLinks($body), $page);
    }

    public function testCreateCollectiveSpendsRubiesOnce(): void
    {
        $this->newSession();
        $this->loginAs('t_novice');
        $once = $this->renderedActionToken('?collective_create');
        $this->setUser('t_novice', ['level' => 10, 'rubies' => 999]);
        $this->post('?collective_create', ['name' => 'Новый колхоз', 'once' => $once]);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective WHERE name = ?', ['Новый колхоз']));
        $this->setUser('t_novice', ['rubies' => 1000]);
        $this->post('?collective_create', ['name' => 'Новый колхоз', 'once' => $once]);
        $this->assertSame(0, (int)$this->user('t_novice')['rubies']);
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_user WHERE id_user = 2 AND status = 1'));
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user = 2');
        $this->setUser('t_novice', ['rubies' => 1000]);
        self::assertSame(409, $this->post('?collective_create', ['name' => 'Другой колхоз', 'once' => $once], false)['code']);
        self::assertSame(1000, (int)$this->user('t_novice')['rubies']);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective WHERE name = ?', ['Другой колхоз']));
    }

    public function testExpiredCollectiveOrderPaysOnce(): void
    {
        self::db()->query('UPDATE kolhoz_collective SET rubies = 10000, rating_gos = 10000000 WHERE id = 1');
        self::db()->query("UPDATE kolhoz_collective_gos SET time = 1, active = '1' WHERE id = 1");
        $this->get('?forum');
        $this->assertSame(12100, $this->ct('rubies'));
        $this->assertSame(0, $this->ct('rating_gos'));
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_gos_ct WHERE id_collective = 1 AND id_gos = 1'));
        $this->get('?forum');
        $this->assertSame(12100, $this->ct('rubies'));
    }

    public function testCompetitionEntryCostsOnce(): void
    {
        $this->setUser('t_mid', ['rubies' => 20, 'goscomp' => 0]);
        $page=$this->decodedLinks($this->get('?comp&in&select=5')['body']);
        preg_match("~href=['\"](\\?comp&in&select=5&order=[0-9]+&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        $this->get($match[1]);
        $this->get($match[1],false);
        $this->assertSame(0, (int)$this->user('t_mid')['rubies']);
        $this->assertSame(1, (int)$this->user('t_mid')['goscomp']);
    }

    private function cashPath(string $currency, int $amount): string
    {
        $page=$this->get('?collective=1&cash&'.$currency)['body'];
        $pattern='/cash&'.$currency.'='.$amount.'&t=[a-f0-9]{64}&once=([a-f0-9]{64})/';
        self::assertSame(1, preg_match($pattern, $this->decodedLinks($page), $match));
        return '?collective=1&cash&'.$currency.'='.$amount.'&once='.$match[1];
    }

    public function testCashRubies(): void
    {
        $path = $this->cashPath('rubies', 100);
        $this->reject($path);
        $this->get($path . $this->token());
        $this->assertSame(10100, $this->ct('rubies'));
        $this->assertSame(9900, (int)$this->user('t_mid')['rubies']);
        $this->assertSame(409, $this->get($path . $this->token(), false)['code']);
        $this->assertSame(10100, $this->ct('rubies'));
    }

    public function testCashCompoundStopsBeforeClaimAndBalance(): void
    {
        $path=$this->cashPath('money',1000);
        $before=$this->state();
        self::assertSame(403,$this->get($path.'&rubies=100',false)['code']);
        self::assertSame(400,$this->get($path.'&rubies=100'.$this->token(),false)['code']);
        self::assertSame($before,$this->state());
        self::assertSame(200,$this->get($path.$this->token(),false)['code']);
        self::assertSame(10001000,$this->ct('money'));
    }

    public function testCashMoney(): void
    {
        $path = $this->cashPath('money', 1000);
        $this->reject($path);
        $this->get($path . $this->token());
        $this->assertSame(10001000, $this->ct('money'));
        $this->assertSame(10000000 - 1000, (int)$this->user('t_mid')['money']);
        $this->assertSame(409, $this->get($path . $this->token(), false)['code']);
        $this->assertSame(10001000, $this->ct('money'));
    }

    public function testCashTwoContributionsAndInsufficientBalance(): void
    {
        $this->setUser('t_mid', ['money' => 2000]);
        $first=$this->cashPath('money', 1000) . $this->token();
        $this->get($first);
        $this->assertSame(409, $this->get($first, false)['code']);
        $second=$this->cashPath('money', 1000) . $this->token();
        $this->get($second);
        $third=$this->cashPath('money', 1000) . $this->token();
        $this->get($third);
        $this->assertSame(10002000, $this->ct('money'));
        $this->assertSame(0, (int)$this->user('t_mid')['money']);
        $this->assertSame(2, (int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_collective_cash WHERE id_user = 3 AND id_collective = 1 AND type = 'money'"));
    }

    public function testCashRejectsMissingNonceAndRemovedMembership(): void
    {
        $invalid='?collective=1&cash&money=1000' . $this->token();
        $before=$this->state();
        self::assertSame(409,$this->get($invalid,false)['code']);
        self::assertSame($before,$this->state());
        $path=$this->cashPath('money',1000) . $this->token();
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user = 3 AND id_collective = 1');
        $money=$this->user('t_mid')['money']; $cash=$this->ct('money');
        $this->get($path,false);
        self::assertSame($money,$this->user('t_mid')['money']);
        self::assertSame($cash,$this->ct('money'));
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_cash WHERE id_user=3 AND id_collective=1'));
    }

    public function testConcurrentCashReplayChargesOnlyOnce(): void
    {
        $path=$this->cashPath('money',1000) . $this->token();
        $beforeMoney=(int)$this->user('t_mid')['money']; $beforeCash=$this->ct('money');
        $multi=curl_multi_init(); $handles=[];
        for ($i=0;$i<2;$i++) {
            $ch=curl_init(TEST_BASE . '/' . $path);
            curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true, CURLOPT_COOKIEFILE=>$this->jar(),
                CURLOPT_COOKIEJAR=>$this->jar(), CURLOPT_TIMEOUT=>30]);
            curl_multi_add_handle($multi,$ch); $handles[]=$ch;
        }
        try {
            do { $status=curl_multi_exec($multi,$running); if ($running) curl_multi_select($multi,0.1); } while ($running && $status===CURLM_OK);
            $codes=[]; foreach ($handles as $ch) $codes[]=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
            sort($codes); self::assertSame([200,409],$codes);
            self::assertSame($beforeMoney-1000,(int)$this->user('t_mid')['money']);
            self::assertSame($beforeCash+1000,$this->ct('money'));
            self::assertSame(1,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_collective_cash WHERE id_user=3 AND id_collective=1 AND type='money'"));
        } finally { foreach ($handles as $ch) { curl_multi_remove_handle($multi,$ch); unset($ch); } curl_multi_close($multi); }
    }

    public function testCashFailureRollsBackClaimAndBalances(): void
    {
        $path=$this->cashPath('money',1000) . $this->token();
        parse_str((string)parse_url($path,PHP_URL_QUERY),$query);
        $before=$this->state();
        self::db()->query("CREATE TRIGGER eco06_cash_fail BEFORE INSERT ON kolhoz_collective_cash FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'synthetic failure'");
        try {
            $this->get($path, false);
            self::assertSame($before,$this->state());
            self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$query['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_cash_fail'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(409,$this->get($path,false)['code']);
    }

    public function testStationAndCouncilArePublicWithoutMembership(): void
    {
        $this->newSession();
        $this->loginAs('t_novice');
        $before = $this->ct('rubies');
        $station = $this->get('?collective=1&station&buy');
        self::assertSame(200, $station['code']);
        self::assertStringNotContainsString('&station&buy&ok', $station['body']);
        self::assertSame(200, $this->get('?collective=1&selsovet')['code']);
        self::assertSame($before, $this->ct('rubies'));
    }

    public function testStation(): void
    {
        $this->get('?collective=1&station&buy');
        $this->assertLink('?collective=1&station&buy', '&station&buy&ok');
        $path = '?collective=1&station&buy&ok';
        $this->reject($path);
        $this->get($path . $this->token());
        $this->assertSame(1, $this->ct('station'));
        $this->assertSame(0, $this->ct('rubies'));
    }

    private function buildingPath(string $name): string
    {
        $page=$this->get('?collective=1&buildings&'.$name.'&level')['body'];
        $pattern='/buildings&'.preg_quote($name,'/').'&level&ok&t=[a-f0-9]{64}&once=([a-f0-9]{64})/';
        self::assertSame(1,preg_match($pattern,$this->decodedLinks($page),$match));
        return '?collective=1&buildings&'.$name.'&level&ok&once='.$match[1];
    }

    public function testBuildingUpgradesAccumulateRatingAndStopWithoutRubies(): void
    {
        self::db()->query('UPDATE kolhoz_collective SET rubies = 15500, soil = 0, rating = 0 WHERE id = 1');
        $first=$this->buildingPath('soil').$this->token();
        $this->get($first);
        self::assertSame(409,$this->get($first,false)['code']);
        $second=$this->buildingPath('soil').$this->token();
        $this->get($second);
        $this->assertSame(2,$this->ct('soil'));
        $this->assertSame(0,$this->ct('rubies'));
        $this->assertSame(7500100000,$this->ct('rating'));
        self::assertSame(409,$this->get($second,false)['code']);
        $this->assertSame(2,$this->ct('soil'));
    }

    public function testBuildingUsesLockedCurrentLevelPrice(): void
    {
        self::db()->query('UPDATE kolhoz_collective SET rubies=15500,soil=0,rating=0 WHERE id=1');
        $path=$this->buildingPath('soil').$this->token();
        self::db()->query('UPDATE kolhoz_collective SET soil=1 WHERE id=1');
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(2,$this->ct('soil')); self::assertSame(10000,$this->ct('rubies'));
        self::assertSame(100000,$this->ct('rating'));
    }

    public function testBuildingRejectsMixedActionsAndRoleLoss(): void
    {
        $path=$this->buildingPath('soil'); $before=$this->state();
        self::assertSame(403,$this->get($path.'&bank',false)['code']); self::assertSame($before,$this->state());
        self::assertSame(400,$this->get($path.'&bank'.$this->token(),false)['code']); self::assertSame($before,$this->state());
        self::db()->query("UPDATE kolhoz_collective_user SET status='7' WHERE id_user=3 AND id_collective=1");
        $before=$this->state(); $this->get($path.$this->token(),false); self::assertSame($before,$this->state());
    }

    public function testConcurrentBuildingRequestChargesOnce(): void
    {
        $path=$this->buildingPath('soil').$this->token(); $rubies=$this->ct('rubies');
        $multi=curl_multi_init(); $handles=[];
        for ($i=0;$i<2;$i++) {
            $ch=curl_init(TEST_BASE . '/' . $path);
            curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,
                CURLOPT_COOKIEFILE=>$this->jar(),CURLOPT_COOKIEJAR=>$this->jar(),CURLOPT_TIMEOUT=>30]);
            curl_multi_add_handle($multi,$ch); $handles[]=$ch;
        }
        try {
            do { $status=curl_multi_exec($multi,$running); if ($running) curl_multi_select($multi,0.1); } while ($running && $status===CURLM_OK);
            $codes=[]; foreach ($handles as $ch) $codes[]=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
            sort($codes); self::assertSame([200,409],$codes);
            self::assertSame(1,$this->ct('soil')); self::assertSame($rubies-10000,$this->ct('rubies'));
        } finally { foreach ($handles as $ch) { curl_multi_remove_handle($multi,$ch); unset($ch); } curl_multi_close($multi); }
    }

    public function testBuildingRollbackRestoresClaimAndBalance(): void
    {
        $path=$this->buildingPath('soil').$this->token(); parse_str((string)parse_url($path,PHP_URL_QUERY),$query);
        $before=$this->state();
        self::db()->query("CREATE TRIGGER eco06_building_fail BEFORE UPDATE ON kolhoz_collective FOR EACH ROW BEGIN IF NEW.soil<>OLD.soil THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic failure'; END IF; END");
        try {
            $this->get($path,false); self::assertSame($before,$this->state());
            self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$query['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_building_fail'); }
        self::assertSame(200,$this->get($path,false)['code']); self::assertSame(409,$this->get($path,false)['code']);
    }

    public function testBuildingMissingOrForeignNonceIsRejected(): void
    {
        $before=$this->state(); $path='?collective=1&buildings&soil&level&ok';
        self::assertSame(409,$this->get($path.$this->token(),false)['code']); self::assertSame($before,$this->state());
        $soil=$this->buildingPath('soil'); parse_str((string)parse_url($soil,PHP_URL_QUERY),$params);
        self::assertSame(409,$this->get('?collective=1&buildings&bank&level&ok&once='.$params['once'].$this->token(),false)['code']);
        self::assertSame($before,$this->state());
    }

    public function testNalog(): void
    {
        $this->assertLink('?collective=1&nalog', '&nalog=5');
        $path = '?collective=1&nalog=5';
        $this->reject($path);
        $this->get($path . $this->token());
        $this->assertSame(5, $this->ct('nalog'));
        $this->assertGreaterThan(time(), $this->ct('time_nalog'));
    }

    public function testEnlarge(): void
    {
        $this->assertLink('?collective=1&selsovet&enlarge=1', '&selsovet&enlarge=1&ok');
        $path = '?collective=1&selsovet&enlarge=1&ok';
        $this->reject($path);
        $this->get($this->confirmedCouncilAction('?collective=1&selsovet&enlarge=1'));
        $this->assertSame(1, $this->ct('users_add'));
        $this->assertSame(10000 - 600, $this->ct('rubies'));
    }

    public function testEnlargeRepeatedAndInsufficientFunds(): void
    {
        self::db()->query('UPDATE kolhoz_collective SET rubies = 1200, users_add = 0 WHERE id = 1');
        $page = '?collective=1&selsovet&enlarge=1';
        $path = $this->confirmedCouncilAction($page);
        $this->get($path);
        $this->assertSame(409, $this->get($path, false)['code']);
        $this->assertSame(1, $this->ct('users_add'));
        $this->get($this->confirmedCouncilAction($page));
        $this->assertSame(2, $this->ct('users_add'));
        $this->assertSame(0, $this->ct('rubies'));
        $this->get($path, false);
        $this->assertSame(2, $this->ct('users_add'));
    }

    public function testFailedExpansionCanUseOriginalConfirmationAfterRollback(): void
    {
        $path = $this->confirmedCouncilAction('?collective=1&selsovet&enlarge=3');
        self::db()->query("CREATE TRIGGER test_enlarge BEFORE UPDATE ON kolhoz_collective
            FOR EACH ROW BEGIN IF NEW.users_add <> OLD.users_add THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END");
        try {
            self::assertSame(500, $this->get($path, false)['code']);
            self::assertSame(10000, $this->ct('rubies'));
            self::assertSame(0, $this->ct('users_add'));
        } finally {
            self::db()->query('DROP TRIGGER IF EXISTS test_enlarge');
        }
        $this->get($path);
        self::assertSame(8500, $this->ct('rubies'));
        self::assertSame(3, $this->ct('users_add'));
    }

    public function testRenameSpendsRubiesAndRejectsInsufficientFunds(): void
    {
        self::db()->query('UPDATE kolhoz_collective SET rubies = 9999 WHERE id = 1');
        $before = $this->dbValue('SELECT name FROM kolhoz_collective WHERE id = 1');
        $path = '?collective=1&selsovet&rename';
        $once = $this->renderedActionToken($path);
        $this->post($path, ['name' => 'Новый колхоз', 'once' => $once]);
        $this->assertSame($before, $this->dbValue('SELECT name FROM kolhoz_collective WHERE id = 1'));
        $this->assertSame(9999, $this->ct('rubies'));
        self::db()->query('UPDATE kolhoz_collective SET rubies = 10000 WHERE id = 1');
        $this->post($path, ['name' => 'Новый колхоз', 'once' => $once]);
        $this->assertSame(409, $this->post($path, ['name' => 'Новый колхоз', 'once' => $once], false)['code']);
        $this->assertSame('Новый колхоз', $this->dbValue('SELECT name FROM kolhoz_collective WHERE id = 1'));
        $this->assertSame(0, $this->ct('rubies'));
    }

    public function testEnlargeRejectsBalanceSpentAfterSnapshot(): void
    {
        $path = $this->confirmedCouncilAction('?collective=1&selsovet&enlarge=1');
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
                $rows = $db->query('SHOW FULL PROCESSLIST');
                while ($row = $rows->fetch_assoc()) {
                    if (str_starts_with($row['Info'] ?? '', 'SELECT id FROM kolhoz_collective WHERE id = ')
                        || str_starts_with($row['Info'] ?? '', 'UPDATE `kolhoz_collective` SET `rubies`')
                        || str_starts_with($row['Info'] ?? '', 'SELECT `rubies` FROM `kolhoz_collective` WHERE `id` = ')) {
                        $waiting = true;
                        break;
                    }
                }
                if (!$waiting) usleep(50000);
            } while (!$waiting && $running && microtime(true) < $deadline);
            $this->assertTrue($waiting, 'Запрос не дождался блокировки кассы');
            $db->query('UPDATE kolhoz_collective SET rubies = 0 WHERE id = 1');
            $db->commit();
            do {
                curl_multi_exec($multi, $running);
                if ($running) curl_multi_select($multi, 0.1);
            } while ($running);
            $this->assertSame(200, curl_getinfo($ch, CURLINFO_HTTP_CODE));
            $this->assertSame(0, $this->ct('rubies'));
            $this->assertSame(0, $this->ct('users_add'));
        } finally {
            $db->rollback();
            curl_multi_remove_handle($multi, $ch);
            unset($ch);
            curl_multi_close($multi);
        }
    }

    private function flowerbedPath(string $action, int $amount = 0): string
    {
        $page=$this->get('?collective=1&flowerbed'.($action==='buy'?'&buy':''))['body'];
        $needle=$action==='buy' ? 'buy&ok' : 'convert='.$amount;
        $pattern='/flowerbed&'.preg_quote($needle,'/').'&t=[a-f0-9]{64}&once=([a-f0-9]{64})/';
        self::assertSame(1,preg_match($pattern,$this->decodedLinks($page),$match));
        return '?collective=1&flowerbed&'.$needle.'&once='.$match[1];
    }

    public function testFlowerbedBuyAndConvert(): void
    {
        $buy=$this->flowerbedPath('buy');
        $this->reject($buy);
        $this->get($buy . $this->token());
        $this->assertSame(1, $this->ct('flowerbed'));
        $this->assertSame(9000, $this->ct('rubies'));
        $this->assertSame(409,$this->get($buy . $this->token(),false)['code']);
        self::db()->query('UPDATE kolhoz_collective SET time_obmen = 1 WHERE id = 1');
        $convert=$this->flowerbedPath('convert',10);
        $this->reject($convert);
        $this->get($convert . $this->token());
        $this->assertSame(9010, $this->ct('rubies'));
        $this->assertSame(10000000 - 100000, $this->ct('money'));
        $this->assertSame(409,$this->get($convert . $this->token(),false)['code']);
        $this->assertSame(9010, $this->ct('rubies'));
    }

    public function testFlowerbedCannotBuyTwiceAndConversionNeedsFunds(): void
    {
        $buy=$this->flowerbedPath('buy') . $this->token();
        $this->get($buy);
        $this->assertSame(409,$this->get($buy,false)['code']);
        $this->assertSame(9000,$this->ct('rubies'));
        self::db()->query('UPDATE kolhoz_collective SET money = 9999, time_obmen = 1 WHERE id = 1');
        $convert=$this->flowerbedPath('convert',1) . $this->token();
        $this->get($convert);
        $this->assertSame(9000,$this->ct('rubies'));
        $this->assertSame(9999,$this->ct('money'));
        $this->assertSame(1,$this->ct('time_obmen'));
    }

    public function testFlowerbedConversionPreservesPartialTimerFormula(): void
    {
        $interval=(int)floor(86400/20); $old=time()-3*$interval;
        self::db()->query('UPDATE kolhoz_collective SET flowerbed=\'1\',level=2,time_obmen='.(int)$old.' WHERE id=1');
        $path=$this->flowerbedPath('convert',1).$this->token();
        $before=$this->ct('money'); $rubies=$this->ct('rubies');
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame($old+$interval,$this->ct('time_obmen'));
        self::assertSame($before-10000,$this->ct('money')); self::assertSame($rubies+1,$this->ct('rubies'));
    }

    public function testFlowerbedRejectsOtherActionTokenAndLostRole(): void
    {
        $buy=$this->flowerbedPath('buy'); parse_str((string)parse_url($buy,PHP_URL_QUERY),$params);
        self::db()->query('UPDATE kolhoz_collective SET flowerbed=\'1\',time_obmen=1 WHERE id=1');
        $before=$this->state();
        self::assertSame(409,$this->get('?collective=1&flowerbed&convert=1&once='.$params['once'].$this->token(),false)['code']);
        self::assertSame($before,$this->state());
        $convert=$this->flowerbedPath('convert',1).$this->token();
        self::db()->query("UPDATE kolhoz_collective_user SET status='7' WHERE id_user=3 AND id_collective=1");
        $before=$this->state();
        $this->get($convert,false);
        self::assertSame($before,$this->state());
    }

    public function testConcurrentFlowerbedBuyUsesNonceOnce(): void
    {
        $path=$this->flowerbedPath('buy').$this->token();
        $before=$this->ct('rubies'); $multi=curl_multi_init(); $handles=[];
        for ($i=0;$i<2;$i++) {
            $ch=curl_init(TEST_BASE . '/' . $path);
            curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$this->jar(),
                CURLOPT_COOKIEJAR=>$this->jar(),CURLOPT_TIMEOUT=>30]);
            curl_multi_add_handle($multi,$ch); $handles[]=$ch;
        }
        try {
            do { $status=curl_multi_exec($multi,$running); if ($running) curl_multi_select($multi,0.1); } while ($running && $status===CURLM_OK);
            $codes=[]; foreach ($handles as $ch) $codes[]=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
            sort($codes); self::assertSame([200,409],$codes);
            self::assertSame($before-1000,$this->ct('rubies')); self::assertSame(1,$this->ct('flowerbed'));
        } finally { foreach ($handles as $ch) { curl_multi_remove_handle($multi,$ch); unset($ch); } curl_multi_close($multi); }
    }

    public function testFlowerbedRejectsConflictingActionsAndInvalidLevel(): void
    {
        $path=$this->flowerbedPath('buy'); $before=$this->state();
        self::assertSame(403,$this->get($path.'&convert=1',false)['code']);
        self::assertSame($before,$this->state());
        self::assertSame(400,$this->get($path.'&convert=1'.$this->token(),false)['code']);
        self::assertSame($before,$this->state());
        self::db()->query('UPDATE kolhoz_collective SET level=0 WHERE id=1');
        $before=$this->state();
        $response=$this->get($path.$this->token(),false);
        self::assertSame(409,$response['code']);
        self::assertStringContainsString('Цветник временно недоступен',$response['body']);
        self::assertSame($before,$this->state());
    }

    public function testFlowerbedConversionFailureRollsBackClaim(): void
    {
        self::db()->query('UPDATE kolhoz_collective SET flowerbed=\'1\',time_obmen=1 WHERE id=1');
        $path=$this->flowerbedPath('convert',1).$this->token();
        parse_str((string)parse_url($path,PHP_URL_QUERY),$params);
        $before=$this->state();
        self::db()->query("CREATE TRIGGER eco06_flowerbed_fail BEFORE UPDATE ON kolhoz_collective FOR EACH ROW BEGIN IF NEW.time_obmen<>OLD.time_obmen THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic failure'; END IF; END");
        try {
            $this->get($path,false); self::assertSame($before,$this->state());
            self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_flowerbed_fail'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(409,$this->get($path,false)['code']);
    }

    private function hangarFuelPath(): string
    {
        $page=$this->get('?collective=1&hangar&gaz=1')['body'];
        self::assertSame(1,preg_match('/hangar&gaz=1&ok&t=[a-f0-9]{64}&once=([a-f0-9]{64})/',$this->decodedLinks($page),$match));
        return '?collective=1&hangar&gaz=1&ok&once='.$match[1];
    }

    public function testHangarFuel(): void
    {
        self::db()->query("INSERT INTO kolhoz_collective_heli SET id = 1, id_collective = 1, id_user = 3, heli = '1', gaz = 0");
        $path=$this->hangarFuelPath();
        $this->reject($path);
        $this->get($path.$this->token());
        $this->assertSame(250, (int)$this->dbValue('SELECT gaz FROM kolhoz_collective_heli WHERE id = 1'));
        $this->assertSame(10000000 - 250000, $this->ct('money'));
    }

    public function testRefuelingCannotChargeTwice(): void
    {
        self::db()->query("INSERT INTO kolhoz_collective_heli SET id = 1, id_collective = 1, id_user = 3, heli = '1', gaz = 0");
        self::db()->query('UPDATE kolhoz_collective SET money = 250000 WHERE id = 1');
        $path=$this->hangarFuelPath().$this->token();
        $this->get($path);
        self::assertSame(409,$this->get($path,false)['code']);
        $this->assertSame(250, (int)$this->dbValue('SELECT gaz FROM kolhoz_collective_heli WHERE id = 1'));
        $this->assertSame(0, $this->ct('money'));
    }

    public function testHangarCallHelicopter(): void
    {
        self::db()->query("INSERT INTO kolhoz_collective_heli SET id = 1, id_collective = 1, id_user = 3, heli = '1', gaz = 100");
        $this->assertLink('?collective=1&hangar', '&hangar&arend=1&page=1');
        $page = $this->get('?collective=1&hangar')['body'];
        self::assertMatchesRegularExpression('/arend=1&page=1&t=[a-f0-9]{64}&once=([a-f0-9]{64})/', $this->decodedLinks($page));
        preg_match('/arend=1&page=1&t=[a-f0-9]{64}&once=([a-f0-9]{64})/', $this->decodedLinks($page), $match);
        $path = '?collective=1&hangar&arend=1&once=' . $match[1];
        $this->reject($path);
        $this->get($path . $this->token());
        $this->assertSame(90, (int)$this->dbValue('SELECT gaz FROM kolhoz_collective_heli WHERE id = 1'));
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_ahlist'));
        $this->assertGreaterThan(time(), (int)$this->user('t_mid')['time_shmel']);
    }

    public function testHangarBuyPlace(): void
    {
        $page=$this->get('?collective=1&hangar&buy_place')['body'];
        self::assertSame(1,preg_match('/hangar&buy_place&ok&t=[a-f0-9]{64}&once=([a-f0-9]{64})/',$this->decodedLinks($page),$match));
        $path='?collective=1&hangar&buy_place&ok&once='.$match[1];
        $this->reject($path);
        $this->get($path . $this->token());
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_heli'));
        $this->assertSame(10000000 - 1000000, $this->ct('money'));
        self::assertSame(409,$this->get($path . $this->token(),false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_heli'));
    }

    public static function buildings(): array
    {
        return ['soil' => ['soil', 10000], 'irrigate' => ['irrigate', 10000], 'school' => ['school', 7000],
            'vet' => ['vet', 10000], 'bank' => ['bank', 10000], 'lib' => ['lib', 10000],
            'greenhouse' => ['greenhouse', 10000]];
    }

    #[DataProvider('buildings')]
    public function testBuildings(string $name, int $price): void
    {
        $path = $this->buildingPath($name);
        $this->reject($path);
        $this->get($path . $this->token());
        $this->assertSame(1, $this->ct($name));
        $this->assertSame(10000 - $price, $this->ct('rubies'));
        $this->assertSame(409,$this->get($path . $this->token(),false)['code']);
        $this->assertSame(1,$this->ct($name));
    }

    public function testJoinCollective(): void
    {
        $this->setUser('t_novice', ['plat_rol' => 'blatnoy', 'plat_rol_time' => time() + 3600]);
        $this->loginAs('t_novice');
        $this->assertLink('?collective=1', '&vhod_v_kh');
        $path = '?collective=1&vhod_v_kh';
        $this->reject($path);
        $this->get($path . $this->token());
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_user WHERE id_user = 2'));
    }

    public function testLeaveCollective(): void
    {
        $this->loginAs('t_rich');
        $this->assertLink('?collective=1&selsovet&leave_ct', '&selsovet&leave_ct&ok');
        $path = '?collective=1&selsovet&leave_ct&ok';
        $this->reject($path);
        $rubies = (int)$this->user('t_rich')['rubies'];
        $this->get($this->confirmedCouncilAction('?collective=1&selsovet&leave_ct'));
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_user WHERE id_user = 4'));
        $this->assertSame($rubies - 1000, (int)$this->user('t_rich')['rubies']);
    }

    public function testSelsovetDeleteComment(): void
    {
        self::db()->query("INSERT INTO kolhoz_collective_chat SET id = 1, id_collective = 1, id_user = 4, msg = 'x', time = 1");
        $this->assertLink('?collective=1&selsovet', '&selsovet&del_komm=1');
        $path = '?collective=1&selsovet&del_komm=1';
        $this->reject($path);
        $this->get($path . $this->token());
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_chat'));
    }

    /** Дом культуры: раздел 1 — «Наш форум», тема 10 с первым сообщением 11 и комментарием 12. */
    private function clubTopic(): void
    {
        $this->get('?collective=1&club'); // создаёт стандартные разделы
        self::db()->query("INSERT INTO kolhoz_collective_club SET id = 10, id_collective = 1, id_user = 3, type = 'tema', mother = 1, name = 't', msg = 'm', time = 1, time_obnov = 1");
        self::db()->query("INSERT INTO kolhoz_collective_club SET id = 11, id_collective = 1, id_user = 3, type = 'komm', mother = 10, msg = 'm', time = 1");
        self::db()->query("INSERT INTO kolhoz_collective_club SET id = 12, id_collective = 1, id_user = 3, type = 'komm', mother = 10, msg = 'c', time = 2");
    }

    public function testClubLockAndPin(): void
    {
        $this->clubTopic();
        foreach (['lock' => 'locked', 'pin' => 'pined'] as $action => $column) {
            $this->assertLink('?collective=1&club=10&moderate', "&club=10&$action");
            $path = "?collective=1&club=10&$action";
            $this->reject($path);
            $this->get($path . $this->token());
            $this->assertSame('1', $this->dbValue("SELECT `$column` FROM kolhoz_collective_club WHERE id = 10"), $action);
        }
    }

    public function testClubDeleteComment(): void
    {
        $this->clubTopic();
        $this->assertLink('?collective=1&club=10', '&club=10&del_komm=12');
        $path = '?collective=1&club=10&del_komm=12';
        $this->reject($path);
        $this->get($path . $this->token());
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_club WHERE id = 12'));
    }

    public function testClubDeleteTopic(): void
    {
        $this->clubTopic();
        $this->assertLink('?collective=1&club=10&del', '&club=10&del=ok');
        $path = '?collective=1&club=10&del=ok';
        $this->reject($path);
        $this->get($path . $this->token());
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_club WHERE mother = 10 OR id = 10'));
    }

    public function testClubMoveSection(): void
    {
        $this->get('?collective=1&club');
        $this->assertLink('?collective=1&club&moderate', '&club&moderate&down=1');
        $path = '?collective=1&club&moderate&down=1';
        $this->reject($path);
        $this->get($path . $this->token());
        $this->assertSame(2, (int)$this->dbValue('SELECT pos FROM kolhoz_collective_club WHERE id = 1'));
        $path = '?collective=1&club&moderate&up=1';
        $this->reject($path);
        $this->get($path . $this->token());
        $this->assertSame(1, (int)$this->dbValue('SELECT pos FROM kolhoz_collective_club WHERE id = 1'));
    }
}
