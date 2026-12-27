<?php

final class MinePurchaseReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->dbExec("INSERT INTO kolhoz_quarry (id,name,`count`,cena) VALUES (1,'Тестовый ресурс',1,1)");
        $this->dbExec('DELETE FROM kolhoz_mine WHERE id_user=3');
        $this->setUser('t_mid', ['level'=>99, 'rubies'=>10000, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_mid');
    }

    private function action(): string
    {
        $page=$this->get('?mymine&new_mine', false)['body'];
        preg_match('~href="(\?mymine&new_mine&ok&once=[a-f0-9]{64}&t=[a-f0-9]{64})"~', $page, $match);
        self::assertNotEmpty($match);
        return $match[1];
    }

    private function countMines(): int
    {
        return (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mine WHERE id_user=3');
    }

    public function testInitialFreeSlotsAreIndividualActions(): void
    {
        for ($i=0; $i<4; $i++) {
            $path=$this->action();
            self::assertSame(200, $this->get($path, false)['code']);
            self::assertSame($i+1, $this->countMines());
            self::assertSame('10000', test_amount($this->user('t_mid')['rubies']));
            self::assertSame(409, $this->get($path, false)['code']);
            self::assertSame($i+1, $this->countMines());
        }
        self::assertSame(200, $this->get($this->action(), false)['code']);
        self::assertSame(5, $this->countMines());
        self::assertSame('9990', test_amount($this->user('t_mid')['rubies']));
    }

    public function testReplayStillFailsAtLimit(): void
    {
        for ($i=0; $i<49; $i++) $this->dbExec('INSERT INTO kolhoz_mine (id_user) VALUES (3)');
        $path=$this->action();
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame(50, $this->countMines());
        self::assertSame('10000', test_amount($this->user('t_mid')['rubies']));
        self::assertSame(409, $this->get($path, false)['code']);
        self::assertSame(50, $this->countMines());
    }

    public function testRollbackAndRetryAfterInsertFailure(): void
    {
        for ($i=0; $i<4; $i++) $this->dbExec('INSERT INTO kolhoz_mine (id_user) VALUES (3)');
        $path=$this->action();
        parse_str((string)parse_url($path, PHP_URL_QUERY), $params);
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_mine_failure BEFORE INSERT ON kolhoz_mine FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
        try {
            self::assertSame(500, $this->get($path, false)['code']);
            self::assertSame(4, $this->countMines());
            self::assertSame('10000', test_amount($this->user('t_mid')['rubies']));
            self::assertSame('0', (string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)', [hash('sha256', $params['once'])]));
        } finally {
            self::db()->query('DROP TRIGGER IF EXISTS eco06_mine_failure');
        }
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame(5, $this->countMines());
        self::assertSame('9990', test_amount($this->user('t_mid')['rubies']));
    }

    public function testCompoundAndInsufficientFundsDoNotConsumeToken(): void
    {
        for ($i=0; $i<4; $i++) $this->dbExec('INSERT INTO kolhoz_mine (id_user) VALUES (3)');
        $path=$this->action();
        self::assertSame(403, $this->get(preg_replace('/&t=[a-f0-9]{64}/', '', $path).'&bomb_all', false)['code']);
        self::assertSame(400, $this->get($path.'&bomb_all', false)['code']);
        self::assertSame(4, $this->countMines());
        $this->setUser('t_mid', ['rubies'=>9]);
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame(4, $this->countMines());
        self::assertSame('9', test_amount($this->user('t_mid')['rubies']));
        $this->setUser('t_mid', ['rubies'=>10000]);
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame(5, $this->countMines());
        self::assertSame('9990', test_amount($this->user('t_mid')['rubies']));
    }
}
