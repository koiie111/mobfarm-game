<?php
// Покупка семян в магазине овощей: цена = floor(money / count * 150), покупается 100 шт.
// Повторная покупка добавляет к той же строке склада.
// Играем за t_novice: у t_mid садовник Ярило при каждом запросе сам сажает семена и платит доход,
// и баланс/склад меняются независимо от покупки.

final class BuyPlantTest extends HttpTestCase
{
    private const PLANT = 5; // уровень 1, money 12, count 1 → цена 1800

    private function purchasePath(): string
    {
        $page=$this->get('?buy_plant');
        self::assertMatchesRegularExpression("~href=['\"](\?buy_plant&select=".self::PLANT."&page=\d+&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page['body']);
        preg_match("~href=['\"](\?buy_plant&select=".self::PLANT."&page=\d+&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page['body'],$m);
        return $m[1];
    }

    private function price(): int
    {
        return (int)floor($this->dbValue('SELECT money / count FROM kolhoz_plant WHERE id = ?', [self::PLANT]) * 150);
    }

    private function stock(int $uid): int
    {
        return (int)$this->dbValue("SELECT COALESCE(SUM(count), 0) FROM kolhoz_warehouse WHERE id_user = ? AND id_plant = ? AND arena = '0'", [$uid, self::PLANT]);
    }

    protected function setUp(): void
    {
        self::resetDb();
    }

    public function testBuyChargesPriceAndAddsStock(): void
    {
        $this->loginAs('t_novice');
        $u = $this->user('t_novice');
        $price = $this->price();
        $this->assertGreaterThan(0, $price);

        $r = $this->get($this->purchasePath());
        $this->assertStringContainsString('Товар успешно куплен', $r['body']);
        $this->assertSame((int)$u['money'] - $price, (int)$this->user('t_novice')['money']);
        $this->assertSame(100, $this->stock((int)$u['id']));
    }

    public function testSecondBuyAddsToSameRow(): void
    {
        $this->loginAs('t_novice');
        $u = $this->user('t_novice');
        $this->get($this->purchasePath());
        $this->get($this->purchasePath());
        $this->assertSame(200, $this->stock((int)$u['id']));
        $rows = $this->dbValue("SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user = ? AND id_plant = ? AND arena = '0'", [$u['id'], self::PLANT]);
        $this->assertSame(1, (int)$rows);
        $this->assertSame((int)$u['money'] - 2 * $this->price(), (int)$this->user('t_novice')['money']);
    }

    public function testReplayAndFreshPage(): void
    {
        $this->loginAs('t_novice');
        $u=$this->user('t_novice'); $path=$this->purchasePath();
        parse_str(parse_url($path,PHP_URL_QUERY),$params);
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame('1',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?) AND user_id=? AND scope=?',[hash('sha256',$params['once']),$u['id'],'buy_plant']));
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame(100,$this->stock((int)$u['id']));
        self::assertSame(200,$this->get($this->purchasePath(),false)['code']);
        self::assertSame(200,$this->stock((int)$u['id']));
        self::assertSame((int)$u['money']-2*$this->price(),(int)$this->user('t_novice')['money']);
    }

    public function testFailedStockWriteRollsBackAndAllowsRetry(): void
    {
        $this->loginAs('t_novice'); $u=$this->user('t_novice'); $path=$this->purchasePath();
        parse_str(parse_url($path,PHP_URL_QUERY),$params);
        $trigger='eco06_reject_stock';
        self::assertTrue(self::db()->query("CREATE TRIGGER `$trigger` BEFORE INSERT ON kolhoz_warehouse FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'test failure'"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame((int)$u['money'],(int)$this->user('t_novice')['money']);
            self::assertSame(0,$this->stock((int)$u['id']));
            self::assertSame('0',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query("DROP TRIGGER IF EXISTS `$trigger`"); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(100,$this->stock((int)$u['id']));
    }

    public function testAllLinksOnPageUseOneCohortToken(): void
    {
        $this->loginAs('t_novice');
        $page=$this->get('?buy_plant')['body'];
        preg_match_all('/[&?]once=([a-f0-9]{64})/',$page,$matches);
        self::assertGreaterThan(1,count($matches[1]));
        self::assertCount(1,array_unique($matches[1]));
    }

    public function testTwoSessionsCannotUseEachOthersToken(): void
    {
        $this->loginAs('t_novice'); $u=$this->user('t_novice');
        $first=$this->purchasePath(); parse_str(parse_url($first,PHP_URL_QUERY),$params);
        $this->newSession(); $this->loginAs('t_novice');
        $second=$this->purchasePath();
        $forged='?buy_plant&select='.self::PLANT.'&t='.$this->csrfToken().'&once='.$params['once'];
        self::assertSame(409,$this->get($forged,false)['code']);
        self::assertSame(0,$this->stock((int)$u['id']));
        self::assertSame(200,$this->get($second,false)['code']);
        self::assertSame(100,$this->stock((int)$u['id']));
    }

    public function testConcurrentPurchasesFromTwoSessionsBothSucceed(): void
    {
        $this->loginAs('t_novice'); $u=$this->user('t_novice');
        $first=$this->purchasePath();
        $firstJar=tempnam(sys_get_temp_dir(),'eco06_cookie_');
        self::assertTrue(copy($this->jar(),$firstJar));
        try {
            $this->newSession(); $this->loginAs('t_novice');
            $second=$this->purchasePath();
            $multi=curl_multi_init(); $handles=[];
            foreach ([[$first,$firstJar],[$second,$this->jar()]] as [$path,$jar]) {
                $ch=curl_init(TEST_BASE.'/'.$path);
                curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$jar,CURLOPT_TIMEOUT=>30]);
                curl_multi_add_handle($multi,$ch); $handles[]=$ch;
            }
            do { curl_multi_exec($multi,$running); if ($running) curl_multi_select($multi,1); } while ($running);
            $codes=[]; foreach ($handles as $ch) { $codes[]=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE); curl_multi_remove_handle($multi,$ch); unset($ch); }
            curl_multi_close($multi); sort($codes);
            self::assertSame([200,200],$codes);
            self::assertSame(200,$this->stock((int)$u['id']));
            self::assertSame((int)$u['money']-2*$this->price(),(int)$this->user('t_novice')['money']);
        } finally { unlink($firstJar); }
    }

    public function testConcurrentRequestsForOneTokenBuyOnlyOnce(): void
    {
        $this->loginAs('t_novice'); $u=$this->user('t_novice'); $path=$this->purchasePath();
        $multi=curl_multi_init(); $handles=[];
        for ($i=0;$i<2;$i++) {
            $ch=curl_init(TEST_BASE.'/'.$path);
            curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$this->jar(),CURLOPT_TIMEOUT=>30]);
            curl_multi_add_handle($multi,$ch); $handles[]=$ch;
        }
        do { curl_multi_exec($multi,$running); if ($running) curl_multi_select($multi,1); } while ($running);
        $codes=[]; foreach ($handles as $ch) { $codes[]=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE); curl_multi_remove_handle($multi,$ch); unset($ch); }
        curl_multi_close($multi); sort($codes);
        self::assertSame([200,409],$codes);
        self::assertSame(100,$this->stock((int)$u['id']));
        self::assertSame((int)$u['money']-$this->price(),(int)$this->user('t_novice')['money']);
    }

    public function testNotEnoughMoneyChangesNothing(): void
    {
        $this->setUser('t_novice', ['money' => 10]);
        $this->loginAs('t_novice');
        $u = $this->user('t_novice');
        $r = $this->get($this->purchasePath());
        $this->assertStringNotContainsString('Товар успешно куплен', $r['body']);
        $this->assertSame(10, (int)$this->user('t_novice')['money']);
        $this->assertSame(0, $this->stock((int)$u['id']));
    }

    public function testPlantAboveLevelIsNotSold(): void
    {
        $id = (int)$this->dbValue('SELECT id FROM kolhoz_plant WHERE level > 1 ORDER BY level LIMIT 1');
        $this->assertGreaterThan(0, $id, 'в справочнике нет растения выше 1 уровня');
        $this->loginAs('t_novice');
        $u = $this->user('t_novice');
        $this->get('?buy_plant&select=' . $id . '&t=' . $this->csrfToken());
        $this->assertSame((int)$u['money'], (int)$this->user('t_novice')['money']);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user = ? AND id_plant = ?', [$u['id'], $id]));
    }

    public function testSqlInjectionInSelectIsHarmless(): void
    {
        $this->loginAs('t_novice');
        $u = $this->user('t_novice');
        $this->get("?buy_plant&select=" . rawurlencode("5' OR '1'='1") . '&t=' . $this->csrfToken());
        $this->assertSame(0, $this->stock((int)$u['id']) % 100, 'покупается ровно целое число партий');
        $this->assertLessThanOrEqual(100, $this->stock((int)$u['id']));
    }
}
