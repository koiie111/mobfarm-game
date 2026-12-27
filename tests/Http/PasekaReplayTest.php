<?php

final class PasekaReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>200, 'paseka_time'=>time()+86400, 'euro'=>100, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_paseka_belts WHERE id_user=3');
        self::db()->query('INSERT INTO kolhoz_paseka_belts (id_user) VALUES (3)');
        $this->loginAs('t_mid');
    }

    private function action(): string
    {
        $page=$this->get('?paseka', false)['body'];
        preg_match('~href="(\?paseka&new_belt&once=[a-f0-9]{64}&t=[a-f0-9]{64})"~', $page, $match);
        self::assertNotEmpty($match);
        return $match[1];
    }

    private function countHives(): int
    {
        return (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_paseka_belts WHERE id_user=3');
    }

    public function testReplayAndNewPurchase(): void
    {
        $path=$this->action();
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame(2, $this->countHives());
        self::assertSame('98', test_amount($this->user('t_mid')['euro']));
        self::assertSame(409, $this->get($path, false)['code']);
        self::assertSame(2, $this->countHives());
        self::assertSame('98', test_amount($this->user('t_mid')['euro']));
        self::assertSame(200, $this->get($this->action(), false)['code']);
        self::assertSame(3, $this->countHives());
        self::assertSame('95', test_amount($this->user('t_mid')['euro']));
    }

    public function testCsrfAndInsufficientFundsPreservePurchase(): void
    {
        $path=$this->action();
        self::assertSame(403, $this->get(preg_replace('/&t=[a-f0-9]{64}/', '', $path), false)['code']);
        self::assertSame(1, $this->countHives());
        $this->setUser('t_mid', ['euro'=>1]);
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame(1, $this->countHives());
        self::assertSame('1', test_amount($this->user('t_mid')['euro']));
        $this->setUser('t_mid', ['euro'=>100]);
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame(2, $this->countHives());
    }

    public function testInsertFailureRollsBackPaymentAndClaim(): void
    {
        $path=$this->action();
        parse_str((string)parse_url($path, PHP_URL_QUERY), $params);
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_paseka_failure BEFORE INSERT ON kolhoz_paseka_belts FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500, $this->get($path, false)['code']);
            self::assertSame(1, $this->countHives());
            self::assertSame('100', test_amount($this->user('t_mid')['euro']));
            self::assertSame('0', (string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)', [hash('sha256', $params['once'])]));
        } finally {
            self::db()->query('DROP TRIGGER IF EXISTS eco06_paseka_failure');
        }
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame(2, $this->countHives());
        self::assertSame('98', test_amount($this->user('t_mid')['euro']));
    }

    public function testRejectedRequestsDoNotCreateInitialHive(): void
    {
        $path=$this->action();
        self::db()->query('DELETE FROM kolhoz_paseka_belts WHERE id_user=3');
        self::assertSame(400, $this->get($path.'&payment_alm', false)['code']);
        self::assertSame(0, $this->countHives());
        self::assertSame(409, $this->get(str_replace('once=', 'once=bad', $path), false)['code']);
        self::assertSame(0, $this->countHives());
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame(1, $this->countHives());
        self::assertSame('99', test_amount($this->user('t_mid')['euro']));
    }
}
