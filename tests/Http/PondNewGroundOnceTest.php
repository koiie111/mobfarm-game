<?php
declare(strict_types=1);

final class PondNewGroundOnceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>30,'rating'=>0,'rubies'=>100,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_mid');
        $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user = 3');
    }

    private function countPonds(): int { return (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3'); }
    private function token(): string
    {
        $page=$this->get('?f_myfarm&new_ground',false);
        self::assertSame(200,$page['code']);
        self::assertMatchesRegularExpression('/&once=([a-f0-9]{64})/',$page['body']);
        preg_match('/&once=([a-f0-9]{64})/',$page['body'],$m); return $m[1];
    }
    private function setCount(int $count): void
    {
        $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user=3');
        for ($i=0;$i<$count;$i++) $this->dbExec("INSERT INTO kolhoz_ground_f (id_user,cultivator) VALUES (3,'1')");
    }

    public function testLastPondKeepsOldPriceAndLimit(): void
    {
        $this->setCount(44);
        $once=$this->token();
        $this->get('?f_myfarm&new_ground&ok&once='.$once.'&t='.$this->csrfToken(),false);
        self::assertSame(45,$this->countPonds());
        self::assertSame('100',test_amount($this->user('t_mid')['rubies']));
        self::assertStringNotContainsString('f_myfarm&new_ground&ok',$this->get('?f_myfarm&new_ground',false)['body']);
    }

    public function testOrdinaryInitializationFillsOnlyMissing(): void
    {
        foreach ([0,2,4] as $count) {
            $this->setCount($count);
            self::assertSame(200,$this->get('?f_myfarm',false)['code']);
            self::assertSame(4,$this->countPonds());
        }
    }

    public function testExplicitActionsCheckCsrfBeforeInitialization(): void
    {
        foreach (['cultivator=1', 'cultivator_all', 'harvest=1', 'harvest_all',
            'seat=1&select=1', 'change_plant&select=1'] as $action) {
            $this->setCount(0);
            self::assertSame(403, $this->get('?f_myfarm&'.$action, false)['code'], $action);
            self::assertSame(0, $this->countPonds(), $action);
        }
        self::assertSame(403, $this->get('?f_myfarm=sv', false)['code']);
        self::assertSame(0, $this->countPonds());
    }

    public function testProtectedPurchaseAndReplayAfterDeletion(): void
    {
        foreach ([0,2,4] as $count) {
            $once=$this->token(); $this->setCount($count);
            $this->setUser('t_mid',['rubies'=>100]);
            $path='?f_myfarm&new_ground&ok&once='.$once;
            self::assertSame(403,$this->get($path,false)['code']);
            self::assertSame($count,$this->countPonds());
            self::assertSame(200,$this->get($path.'&t='.$this->csrfToken(),false)['code']);
            self::assertSame(5,$this->countPonds());
            self::assertSame('90',(string)$this->user('t_mid')['rubies']);
            $this->setCount(1);
            self::assertSame(409,$this->get($path.'&t='.$this->csrfToken(),false)['code']);
            self::assertSame(1,$this->countPonds());
            self::assertSame('90',(string)$this->user('t_mid')['rubies']);
        }
    }

    public function testCompoundAndInsufficientDoNotInitialize(): void
    {
        $once=$this->token(); $this->setCount(0);
        $path='?f_myfarm&new_ground&ok&harvest=1&once='.$once;
        self::assertSame(403,$this->get($path,false)['code']);
        self::assertSame(400,$this->get($path.'&t='.$this->csrfToken(),false)['code']);
        self::assertSame(0,$this->countPonds());
        $this->setUser('t_mid',['rubies'=>1]);
        $response=$this->get('?f_myfarm&new_ground&ok&once='.$once.'&t='.$this->csrfToken(),false);
        self::assertSame(200,$response['code']);
        self::assertStringContainsString('не хватает',$response['body']);
        self::assertSame(0,$this->countPonds());
        self::assertSame('1',(string)$this->user('t_mid')['rubies']);
        $this->setUser('t_mid',['rubies'=>100]);
        $this->get('?f_myfarm&new_ground&ok&once='.$once.'&t='.$this->csrfToken(),false);
        self::assertSame(5,$this->countPonds());
    }

    public function testInsertFailureRestoresPaymentAndNonce(): void
    {
        $once=$this->token();
        self::assertSame(4,$this->countPonds());
        self::assertTrue(self::db()->query("ALTER TABLE kolhoz_ground_f ADD CONSTRAINT reject_paid_pond CHECK (id_user <> 3 OR cultivator = '1')"),self::db()->error);
        try {
            $path='?f_myfarm&new_ground&ok&once='.$once.'&t='.$this->csrfToken();
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(4,$this->countPonds());
            self::assertSame('100',(string)$this->user('t_mid')['rubies']);
            self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$once)]));
        } finally { self::db()->query('ALTER TABLE kolhoz_ground_f DROP CHECK reject_paid_pond'); }
        $this->get($path,false);
        self::assertSame(5,$this->countPonds());
        self::assertSame('90',(string)$this->user('t_mid')['rubies']);
    }
}
