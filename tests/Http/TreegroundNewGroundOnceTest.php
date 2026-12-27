<?php
declare(strict_types=1);

final class TreegroundNewGroundOnceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>30,'rating'=>0,'rubies'=>100,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_mid');
        $this->dbExec('DELETE FROM kolhoz_treeground WHERE id_user = 3');
    }

    private function countTreegrounds(): int { return (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_treeground WHERE id_user=3'); }
    private function token(): string
    {
        $page=$this->get('?mytreefarm&new_petground',false);
        self::assertSame(200,$page['code']);
        self::assertMatchesRegularExpression('/&once=([a-f0-9]{64})/',$page['body']);
        preg_match('/&once=([a-f0-9]{64})/',$page['body'],$m); return $m[1];
    }
    private function setCount(int $count): void
    {
        $this->dbExec('DELETE FROM kolhoz_treeground WHERE id_user=3');
        for ($i=0;$i<$count;$i++) $this->dbExec("INSERT INTO kolhoz_treeground (id_user) VALUES (3)");
    }

    public function testOrdinaryInitializationFillsOnlyMissing(): void
    {
        foreach ([0,2,4] as $count) {
            $this->setCount($count);
            self::assertSame(200,$this->get('?mytreefarm',false)['code']);
            self::assertSame(4,$this->countTreegrounds());
        }
    }

    public function testExplicitActionsCheckCsrfBeforeInitialization(): void
    {
        foreach (['level=1', 'level_all=1', 'ydob_all', 'money=1', 'money_all',
            'food=1&select=1', 'sell=1&ok', 'sell_all_t&ok', 'buy=1&select=1&ok',
            'buy_tree_all&select=1&ok'] as $action) {
            $this->setCount(0);
            self::assertSame(403, $this->get('?mytreefarm&'.$action, false)['code'], $action);
            self::assertSame(0, $this->countTreegrounds(), $action);
        }
        self::assertSame(403, $this->get('?mytreefarm=sv', false)['code']);
        self::assertSame(0, $this->countTreegrounds());
    }

    public function testProtectedPurchaseAndReplayAfterDeletion(): void
    {
        foreach ([0,2,4] as $count) {
            $once=$this->token(); $this->setCount($count);
            $this->setUser('t_mid',['rubies'=>100]);
            $path='?mytreefarm&new_petground&ok&once='.$once;
            self::assertSame(403,$this->get($path,false)['code']);
            self::assertSame($count,$this->countTreegrounds());
            self::assertSame(200,$this->get($path.'&t='.$this->csrfToken(),false)['code']);
            self::assertSame(5,$this->countTreegrounds());
            self::assertSame('90',(string)$this->user('t_mid')['rubies']);
            $this->setCount(1);
            self::assertSame(409,$this->get($path.'&t='.$this->csrfToken(),false)['code']);
            self::assertSame(1,$this->countTreegrounds());
            self::assertSame('90',(string)$this->user('t_mid')['rubies']);
        }
    }

    public function testCompoundAndInsufficientDoNotInitialize(): void
    {
        $once=$this->token(); $this->setCount(0);
        $path='?mytreefarm&new_petground&ok&money_all=1&once='.$once;
        self::assertSame(403,$this->get($path,false)['code']);
        self::assertSame(400,$this->get($path.'&t='.$this->csrfToken(),false)['code']);
        self::assertSame(0,$this->countTreegrounds());
        $this->setUser('t_mid',['rubies'=>1]);
        $response=$this->get('?mytreefarm&new_petground&ok&once='.$once.'&t='.$this->csrfToken(),false);
        self::assertSame(200,$response['code']);
        self::assertStringContainsString('не хватает',$response['body']);
        self::assertSame(0,$this->countTreegrounds());
        self::assertSame('1',(string)$this->user('t_mid')['rubies']);
        $this->setUser('t_mid',['rubies'=>100]);
        $this->get('?mytreefarm&new_petground&ok&once='.$once.'&t='.$this->csrfToken(),false);
        self::assertSame(5,$this->countTreegrounds());
    }

    public function testInsertFailureRestoresPaymentAndNonce(): void
    {
        $once=$this->token();
        self::assertSame(4,$this->countTreegrounds());
        self::assertTrue(self::db()->query('ALTER TABLE kolhoz_treeground ADD COLUMN test_gate INT NOT NULL DEFAULT 0'),self::db()->error);
        self::assertTrue(self::db()->query('ALTER TABLE kolhoz_treeground ADD CONSTRAINT reject_paid_treeground CHECK (test_gate = 0)'),self::db()->error);
        self::assertTrue(self::db()->query('ALTER TABLE kolhoz_treeground ALTER test_gate SET DEFAULT 1'),self::db()->error);
        try {
            $path='?mytreefarm&new_petground&ok&once='.$once.'&t='.$this->csrfToken();
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(4,$this->countTreegrounds());
            self::assertSame('100',(string)$this->user('t_mid')['rubies']);
            self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$once)]));
        } finally { self::db()->query('ALTER TABLE kolhoz_treeground DROP CHECK reject_paid_treeground'); self::db()->query('ALTER TABLE kolhoz_treeground DROP COLUMN test_gate'); }
        $this->get($path,false);
        self::assertSame(5,$this->countTreegrounds());
        self::assertSame('90',(string)$this->user('t_mid')['rubies']);
    }
}
