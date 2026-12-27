<?php

final class PasekaPaymentReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>200, 'paseka_time'=>time()+86400, 'zkl'=>12, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_paseka_belts WHERE id_user=3');
        self::db()->query('INSERT INTO kolhoz_paseka_belts (id_user) VALUES (3)');
        $this->loginAs('t_mid');
    }

    private function action(): string
    {
        $page=$this->get('?paseka', false)['body'];
        preg_match('~href="(\?paseka&payment_alm&once=[a-f0-9]{64}&t=[a-f0-9]{64})"~', $page, $match);
        self::assertNotEmpty($match);
        return $match[1];
    }

    public function testReplayAndNewExtensionKeepPriceAndDuration(): void
    {
        $expires=(int)$this->user('t_mid')['paseka_time'];
        $path=$this->action();
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame($expires+259200, (int)$this->user('t_mid')['paseka_time']);
        self::assertSame('9', test_amount($this->user('t_mid')['zkl']));
        self::assertSame(409, $this->get($path, false)['code']);
        self::assertSame($expires+259200, (int)$this->user('t_mid')['paseka_time']);
        self::assertSame('9', test_amount($this->user('t_mid')['zkl']));
        self::assertSame(200, $this->get($this->action(), false)['code']);
        self::assertSame($expires+518400, (int)$this->user('t_mid')['paseka_time']);
        self::assertSame('6', test_amount($this->user('t_mid')['zkl']));
    }

    public function testFailureRollsBackAndAllowsRetry(): void
    {
        $path=$this->action();
        parse_str((string)parse_url($path, PHP_URL_QUERY), $params);
        $expires=(int)$this->user('t_mid')['paseka_time'];
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_paseka_pay_failure BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.paseka_time <> OLD.paseka_time THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END"));
        try {
            self::assertSame(500, $this->get($path, false)['code']);
            self::assertSame($expires, (int)$this->user('t_mid')['paseka_time']);
            self::assertSame('12', test_amount($this->user('t_mid')['zkl']));
            self::assertSame('0', (string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)', [hash('sha256', $params['once'])]));
        } finally {
            self::db()->query('DROP TRIGGER IF EXISTS eco06_paseka_pay_failure');
        }
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame($expires+259200, (int)$this->user('t_mid')['paseka_time']);
        self::assertSame('9', test_amount($this->user('t_mid')['zkl']));
    }

    public function testCompoundAndInsufficientFundsPreserveToken(): void
    {
        $path=$this->action();
        $expires=(int)$this->user('t_mid')['paseka_time'];
        self::db()->query('DELETE FROM kolhoz_paseka_belts WHERE id_user=3');
        self::assertSame(403, $this->get(preg_replace('/&t=[a-f0-9]{64}/', '', $path).'&product=1', false)['code']);
        self::assertSame(400, $this->get($path.'&product=1', false)['code']);
        self::assertSame(403, $this->get(preg_replace('/&t=[a-f0-9]{64}/', '', $path), false)['code']);
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_paseka_belts WHERE id_user=3'));
        $this->setUser('t_mid', ['zkl'=>2]);
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame($expires, (int)$this->user('t_mid')['paseka_time']);
        self::assertSame('2', test_amount($this->user('t_mid')['zkl']));
        $this->setUser('t_mid', ['zkl'=>12]);
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame($expires+259200, (int)$this->user('t_mid')['paseka_time']);
        self::assertSame('9', test_amount($this->user('t_mid')['zkl']));
    }

    public function testExpiredPaymentStartsAtCurrentTime(): void
    {
        $this->setUser('t_mid', ['paseka_time'=>0]);
        $path=$this->action();
        $before=time();
        self::assertSame(200, $this->get($path, false)['code']);
        $expires=(int)$this->user('t_mid')['paseka_time'];
        self::assertGreaterThanOrEqual($before+259200, $expires);
        self::assertLessThanOrEqual(time()+259200, $expires);
    }
}
