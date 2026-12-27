<?php
final class WarehouseAtomicSaleTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'money'=>1000,'double_res'=>0,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_warehouse WHERE id_user=2');
        self::db()->query('DELETE FROM kolhoz_collective_user WHERE id_user=2');
        $this->dbExec("INSERT INTO kolhoz_warehouse (id_user,id_plant,`count`,fish,arena,shop) VALUES (2,5,10,0,'0',0)");
        $this->loginAs('t_novice');
    }
    private function action(): string
    {
        $page=$this->get('?warehouse',false)['body'];
        preg_match("~href=['\"](\\?warehouse&sell=[0-9]+&t=[a-f0-9]{64}(?:&once=[a-f0-9]{64})?)['\"]~",$page,$m);
        self::assertNotEmpty($m); return $m[1];
    }
    public function testFailureRollsBackSaleClaimAndAllowsRetry(): void
    {
        $path=$this->action(); parse_str(parse_url($path,PHP_URL_QUERY),$params); $before=$this->user('t_novice');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_sale_failure BEFORE DELETE ON kolhoz_warehouse FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame($before['money'],$this->user('t_novice')['money']);
            self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user=2'));
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_sale_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user=2'));
        self::assertSame(409,$this->get($path,false)['code']);
    }
    public function testFractionalTaxIsFlooredAndCreditedOnce(): void
    {
        $ct=(int)$this->dbValue('SELECT id FROM kolhoz_collective ORDER BY id LIMIT 1');
        $this->dbExec('INSERT INTO kolhoz_collective_user (id_user,id_collective,status) VALUES (2,?,7)',[$ct]);
        $this->dbExec('UPDATE kolhoz_collective SET nalog=9 WHERE id=?',[$ct]);
        $cash=test_amount($this->dbValue('SELECT money FROM kolhoz_collective WHERE id=?',[$ct]));
        $before=$this->user('t_novice'); $path=$this->action();
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame((string)((int)$before['money']+110),test_amount($this->user('t_novice')['money']));
        self::assertSame((string)((int)$cash+10),test_amount($this->dbValue('SELECT money FROM kolhoz_collective WHERE id=?',[$ct])));
        self::assertSame('1',(string)$this->dbValue("SELECT COUNT(*) FROM kolhoz_collective_cash WHERE id_user=2 AND id_collective=? AND type='money' AND `count`=10",[$ct]));
    }
    public function testFishCannotBeSoldWithPlantCategoryToken(): void
    {
        $this->dbExec("INSERT INTO kolhoz_warehouse (id_user,id_plant,`count`,fish,arena,shop) VALUES (2,1,10,1,'0',NULL)");
        $id=(int)$this->dbValue('SELECT MAX(id) FROM kolhoz_warehouse WHERE id_user=2 AND fish=1');
        $plantPath=$this->action(); parse_str(parse_url($plantPath,PHP_URL_QUERY),$params);
        self::assertSame(409,$this->get('?warehouse&sell='.$id.'&fish&t='.$params['t'].'&once='.$params['once'],false)['code']);
        self::assertSame('1',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id=?',[$id]));
        $page=$this->get('?warehouse',false)['body'];
        preg_match("~href=['\"](\\?warehouse&sell=".$id."&fish&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m); self::assertSame(200,$this->get($m[1],false)['code']);
        self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id=?',[$id]));
    }
    public function testLargePriceIsExactInDisplayAndBalance(): void
    {
        self::db()->query('UPDATE kolhoz_plant SET money=2147483647, `count`=1 WHERE id=5');
        self::db()->query('UPDATE kolhoz_warehouse SET `count`=2147483647 WHERE id_user=2');
        $this->setUser('t_novice',['money'=>0]);
        $page=$this->get('?warehouse',false)['body'];
        self::assertStringContainsString('4611686014132420609',$page);
        preg_match("~href=['\"](\\?warehouse&sell=[0-9]+&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m); self::assertSame(200,$this->get($m[1],false)['code']);
        self::assertSame('4611686014132420609',test_amount($this->user('t_novice')['money']));
        // Следующий redirect показывает уведомление и штатно обнуляет umoney.
    }
    public function testSingleDoubleBonusIsAppliedBeforeFloor(): void
    {
        self::db()->query('UPDATE kolhoz_plant SET money=1, `count`=3 WHERE id=5');
        self::db()->query('UPDATE kolhoz_warehouse SET `count`=2 WHERE id_user=2');
        $this->setUser('t_novice',['double_res'=>time()+3600]); $before=$this->user('t_novice');
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame((string)((int)$before['money']+1),test_amount($this->user('t_novice')['money']));
    }
    public function testBulkKeepsExistingDoubleBonusComposition(): void
    {
        $this->dbExec("INSERT INTO kolhoz_warehouse (id_user,id_plant,`count`,fish,arena,shop) VALUES (2,5,10,0,'0',1)");
        $this->setUser('t_novice',['double_res'=>time()+3600]); $before=$this->user('t_novice');
        $page=$this->get('?warehouse',false)['body'];
        preg_match("~href=['\"](\\?warehouse&sell_all&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m); self::assertSame(200,$this->get($m[1],false)['code']);
        self::assertSame((string)((int)$before['money']+720),test_amount($this->user('t_novice')['money']));
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user=2'));
    }
    public function testAmbiguousSaleDoesNotMutateAnything(): void
    {
        $path=$this->action(); $before=$this->user('t_novice');
        self::assertSame(400,$this->get($path.'&sell_all',false)['code']);
        self::assertSame($before['money'],$this->user('t_novice')['money']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user=2'));
        self::assertSame(200,$this->get($path,false)['code']);
    }
    public function testTwoSessionsSellOneExistingStockOnlyOnce(): void
    {
        $first=$this->action(); $jarOne=tempnam(sys_get_temp_dir(),'mf_sale_');
        self::assertNotFalse($jarOne); self::assertTrue(copy($this->jar(),$jarOne));
        $this->newSession(); $this->loginAs('t_novice'); $second=$this->action();
        $jarTwo=$this->jar(); parse_str(parse_url($first,PHP_URL_QUERY),$a); parse_str(parse_url($second,PHP_URL_QUERY),$b);
        if (isset($a['once'],$b['once'])) self::assertNotSame($a['once'],$b['once']);
        try {
            $before=$this->user('t_novice');
            $this->runConcurrently([[$first,$jarOne],[$second,$jarTwo]], 'stock');
            self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user=2'));
            self::assertSame((string)((int)$before['money']+120),test_amount($this->user('t_novice')['money']));
            if (isset($a['once'],$b['once'])) self::assertSame('1',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash IN (UNHEX(?),UNHEX(?))',[hash('sha256',$a['once']),hash('sha256',$b['once'])]));
        } finally { unlink($jarOne); }
    }
    public static function requestOrders(): array { return [[false],[true]]; }
    #[\PHPUnit\Framework\Attributes\DataProvider('requestOrders')]
    public function testSaleAndCollectiveDepositDoNotDeadlock(bool $opponentFirst): void
    {
        $ct=(int)$this->dbValue('SELECT id FROM kolhoz_collective ORDER BY id LIMIT 1');
        $this->dbExec('INSERT INTO kolhoz_collective_user (id_user,id_collective,status) VALUES (2,?,7)',[$ct]);
        $this->dbExec('UPDATE kolhoz_collective SET nalog=9 WHERE id=?',[$ct]);
        $this->setUser('t_novice',['money'=>10000]); $this->get('?myfarm',false);
        $first=$this->action(); $jarOne=tempnam(sys_get_temp_dir(),'mf_sale_');
        self::assertNotFalse($jarOne); self::assertTrue(copy($this->jar(),$jarOne));
        $this->newSession(); $this->loginAs('t_novice'); $this->get('?myfarm',false);
        $cashPage=$this->get('?collective='.$ct.'&cash&money')['body'];
        self::assertSame(1,preg_match('/cash&money=1000&t=[a-f0-9]{64}&once=([a-f0-9]{64})/',$cashPage,$cashMatch));
        $cash='?collective='.$ct.'&cash&money=1000&t='.$this->csrfToken().'&once='.$cashMatch[1]; $jarTwo=$this->jar();
        $before=$this->user('t_novice'); $ctBefore=(int)$this->dbValue('SELECT money FROM kolhoz_collective WHERE id=?',[$ct]);
        try {
            $requests=[[$first,$jarOne],[$cash,$jarTwo]];
            $this->runConcurrently($opponentFirst ? array_reverse($requests) : $requests, 'collective', $ct);
            self::assertSame((string)((int)$before['money']+110-1000),test_amount($this->user('t_novice')['money']));
            self::assertSame((string)($ctBefore+1010),test_amount($this->dbValue('SELECT money FROM kolhoz_collective WHERE id=?',[$ct])));
            self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user=2'));
        } finally { unlink($jarOne); }
    }
    #[\PHPUnit\Framework\Attributes\DataProvider('requestOrders')]
    public function testSaleAndLeavingCollectiveDoNotDeadlockOrTaxStaleMembership(bool $opponentFirst): void
    {
        $ct=(int)$this->dbValue('SELECT id FROM kolhoz_collective ORDER BY id LIMIT 1');
        $this->dbExec('INSERT INTO kolhoz_collective_user (id_user,id_collective,status) VALUES (2,?,7)',[$ct]);
        $this->dbExec('UPDATE kolhoz_collective SET nalog=9 WHERE id=?',[$ct]);
        $this->setUser('t_novice',['money'=>10000,'rubies'=>2000]); $this->get('?myfarm',false);
        $first=$this->action(); $jarOne=tempnam(sys_get_temp_dir(),'mf_sale_');
        self::assertNotFalse($jarOne); self::assertTrue(copy($this->jar(),$jarOne));
        $this->newSession(); $this->loginAs('t_novice'); $this->get('?myfarm',false);
        $leave=$this->confirmedCouncilAction('?collective='.$ct.'&selsovet&leave_ct'); $jarTwo=$this->jar();
        $before=$this->user('t_novice'); $ctBefore=(int)$this->dbValue('SELECT money FROM kolhoz_collective WHERE id=?',[$ct]);
        try {
            $requests=[[$first,$jarOne],[$leave,$jarTwo]];
            $this->runConcurrently($opponentFirst ? array_reverse($requests) : $requests, 'membership', $ct);
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_user WHERE id_user=2 AND id_collective=?',[$ct]));
            self::assertSame((string)((int)$before['rubies']-1000),test_amount($this->user('t_novice')['rubies']));
            $left=(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user=2');
            self::assertContains($left,[0,1]);
            $money=(int)test_amount($this->user('t_novice')['money'])-(int)$before['money'];
            $tax=(int)test_amount($this->dbValue('SELECT money FROM kolhoz_collective WHERE id=?',[$ct]))-$ctBefore;
            // Если выход завершился до загрузки контекста, продажа без налога законна.
            self::assertContains([$left,$money,$tax],[[0,110,10],[0,120,0],[1,0,0]]);
        } finally { unlink($jarOne); }
    }
    /** @param list<array{string,string}> $requests */
    private function runConcurrently(array $requests, string $hold, int $ct=0): void
    {
        if (TEST_DB_NAME!=='kolhoz_test') throw new RuntimeException('Недопустимая тестовая БД');
        $db=self::db(); $monitor=new mysqli(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME);
        if ($monitor->connect_errno) throw new RuntimeException('Нет тестового подключения');
        $multi=curl_multi_init(); $handles=[]; $locked=false;
        try {
            self::assertTrue($db->begin_transaction()); $locked=true;
            $lock=match ($hold) {
                'stock'=>'SELECT id FROM kolhoz_warehouse WHERE id_user=2 FOR UPDATE',
                'collective'=>'SELECT id FROM kolhoz_collective WHERE id='.(int)$ct.' FOR UPDATE',
                'membership'=>'SELECT id FROM kolhoz_collective_user WHERE id_user=2 AND id_collective='.(int)$ct.' FOR UPDATE',
                default=>throw new InvalidArgumentException('Неизвестная блокировка'),
            };
            self::assertNotFalse($db->query($lock));
            foreach ($requests as [$path,$jar]) {
                $ch=curl_init(TEST_BASE.'/'.$path);
                curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_TIMEOUT=>20,CURLOPT_COOKIEFILE=>$jar]);
                curl_multi_add_handle($multi,$ch); $handles[]=$ch;
                // Первый запрос доходит до блокировки до запуска второго: проверяем оба порядка отдельно.
                $deadline=microtime(true)+8; $waiting=0;
                do {
                    curl_multi_exec($multi,$running);
                    $result=$monitor->query("SELECT COUNT(*) FROM information_schema.processlist WHERE ID<>CONNECTION_ID() AND DB=DATABASE() AND COMMAND IN ('Query','Execute') AND (INFO LIKE '%kolhoz_user%' OR INFO LIKE '%kolhoz_warehouse%' OR INFO LIKE '%kolhoz_collective%')");
                    if (!$result) throw new RuntimeException('Не удалось проверить ожидания блокировки');
                    $waiting=(int)$result->fetch_row()[0]; $result->free();
                    if ($waiting>=count($handles)) break;
                    usleep(10000);
                } while (microtime(true)<$deadline);
                self::assertGreaterThanOrEqual(count($handles),$waiting,'Запрос должен ожидать контролируемую блокировку');
                if ($hold==='stock' && count($handles)===1) {
                    $queries=$monitor->query("SELECT INFO FROM information_schema.processlist WHERE ID<>CONNECTION_ID() AND DB=DATABASE() AND COMMAND IN ('Query','Execute')");
                    if (!$queries) throw new RuntimeException('Не удалось прочитать ожидающий запрос');
                    $stockAction=false;
                    while ($row=$queries->fetch_row()) {
                        $sql=(string)$row[0];
                        if (stripos($sql,'kolhoz_warehouse')!==false && !str_contains($sql,'`count`="0"')) $stockAction=true;
                    }
                    $queries->free();
                    self::assertTrue($stockAction,'Должен ожидать запрос продажи, а не фоновая очистка склада');
                }
            }
            self::assertTrue($db->commit()); $locked=false;
            do { curl_multi_exec($multi,$running); if ($running) curl_multi_select($multi,0.1); } while ($running);
            foreach ($handles as $ch) self::assertSame(200,(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE));
        } finally {
            if ($locked) $db->rollback();
            foreach ($handles as $ch) { curl_multi_remove_handle($multi,$ch); unset($ch); }
            curl_multi_close($multi); $monitor->close();
        }
    }

}
