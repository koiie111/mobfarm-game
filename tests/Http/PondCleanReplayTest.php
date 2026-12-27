<?php
declare(strict_types=1);

final class PondCleanReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>30, 'rating'=>0, 'rubies'=>100, 'time_cp'=>time()+3600, 'count_cp'=>2, 'last_plant_f'=>0, 'last_soil_f'=>0, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user=3');
        $this->loginAs('t_mid');
    }

    private function action(): string
    {
        $page=$this->get('?f_myfarm&clean_grounds', false)['body'];
        preg_match('~href="(\?f_myfarm&clean_grounds&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~', $page, $match);
        self::assertNotEmpty($match);
        return $match[1];
    }

    private function countPonds(): int
    {
        return (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3');
    }

    public function testPaidCleaningAndReplayCannotCleanNewFishOrInitialize(): void
    {
        $path=$this->action();
        $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user=3 ORDER BY id DESC LIMIT 3');
        $this->dbExec("UPDATE kolhoz_ground_f SET id_plant=5,cultivator='1' WHERE id_user=3");
        $before=time();
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame(4, $this->countPonds());
        self::assertSame('80', test_amount($this->user('t_mid')['rubies']));
        self::assertSame(3, (int)$this->user('t_mid')['count_cp']);
        self::assertGreaterThanOrEqual($before+86400, (int)$this->user('t_mid')['time_cp']);
        self::assertLessThanOrEqual(time()+86400, (int)$this->user('t_mid')['time_cp']);
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant<>0'));
        $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user=3 ORDER BY id DESC LIMIT 3');
        $this->dbExec("UPDATE kolhoz_ground_f SET id_plant=5,cultivator='1' WHERE id_user=3");
        self::assertSame(409, $this->get($path, false)['code']);
        self::assertSame(1, $this->countPonds());
        self::assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant=5'));
        self::assertSame('80', test_amount($this->user('t_mid')['rubies']));
        self::assertSame(3, (int)$this->user('t_mid')['count_cp']);
        self::assertSame(200, $this->get($this->action(), false)['code']);
        self::assertSame('50', test_amount($this->user('t_mid')['rubies']));
        self::assertSame(4, (int)$this->user('t_mid')['count_cp']);
    }

    public function testFailedUpdateRollsBackInitializationChargeAndClaim(): void
    {
        $path=$this->action(); parse_str((string)parse_url($path, PHP_URL_QUERY), $params);
        $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user=3 ORDER BY id DESC LIMIT 3');
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_pond_clean_failure BEFORE UPDATE ON kolhoz_ground_f FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic failure'"));
        try {
            self::assertSame(500, $this->get($path, false)['code']);
            self::assertSame(1, $this->countPonds());
            self::assertSame('100', test_amount($this->user('t_mid')['rubies']));
            self::assertSame(2, (int)$this->user('t_mid')['count_cp']);
            self::assertSame('0', (string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)', [hash('sha256', $params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_pond_clean_failure'); }
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame(4, $this->countPonds());
        self::assertSame('80', test_amount($this->user('t_mid')['rubies']));
    }

    public function testCompoundAndInsufficientFundsDoNotInitializeOrConsume(): void
    {
        $path=$this->action();
        $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user=3');
        self::assertSame(403, $this->get(preg_replace('/&t=[a-f0-9]{64}/', '', $path).'&harvest=1', false)['code']);
        self::assertSame(400, $this->get($path.'&harvest=1', false)['code']);
        self::assertSame(0, $this->countPonds());
        $this->setUser('t_mid', ['rubies'=>19]);
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame(0, $this->countPonds());
        self::assertSame('19', test_amount($this->user('t_mid')['rubies']));
        $this->setUser('t_mid', ['rubies'=>100]);
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame(4, $this->countPonds());
        self::assertSame('80', test_amount($this->user('t_mid')['rubies']));
    }

    public function testExpiredCooldownStillClearsForFree(): void
    {
        $this->setUser('t_mid', ['time_cp'=>0]);
        $path=$this->action();
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame('100', test_amount($this->user('t_mid')['rubies']));
        self::assertSame(3, (int)$this->user('t_mid')['count_cp']);
    }
}
