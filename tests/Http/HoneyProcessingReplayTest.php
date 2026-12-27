<?php

final class HoneyProcessingReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>200, 'med'=>300, 'zkl'=>0, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_mid');
    }

    private function actions(): array
    {
        $page=$this->get('?processing', false)['body'];
        preg_match_all('~href="(\?almaznaya&processing=[123]&once=[a-f0-9]{64}&t=[a-f0-9]{64})"~', $page, $matches);
        self::assertCount(3, $matches[1]);
        return $matches[1];
    }

    public function testPackagesUsePageTokenAndRetainAmounts(): void
    {
        foreach ([[10,1],[50,5],[100,10]] as $index=>[$honey,$keys]) {
            $this->setUser('t_mid', ['med'=>300, 'zkl'=>0]);
            $paths=$this->actions();
            self::assertSame(200, $this->get($paths[$index], false)['code']);
            self::assertSame((string)(300-$honey), test_amount($this->user('t_mid')['med']));
            self::assertSame((string)$keys, test_amount($this->user('t_mid')['zkl']));
            self::assertSame(409, $this->get($paths[($index+1)%3], false)['code']);
            self::assertSame((string)(300-$honey), test_amount($this->user('t_mid')['med']));
            self::assertSame((string)$keys, test_amount($this->user('t_mid')['zkl']));
        }
        $new=$this->actions();
        self::assertSame(200, $this->get($new[0], false)['code']);
        self::assertSame('190', test_amount($this->user('t_mid')['med']));
        self::assertSame('11', test_amount($this->user('t_mid')['zkl']));
    }

    public function testFailureRollsBackDebitAndClaimAndAllowsRetry(): void
    {
        $path=$this->actions()[1];
        parse_str((string)parse_url($path, PHP_URL_QUERY), $params);
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_honey_failure BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.zkl <> OLD.zkl THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END"));
        try {
            self::assertSame(500, $this->get($path, false)['code']);
            self::assertSame('300', test_amount($this->user('t_mid')['med']));
            self::assertSame('0', test_amount($this->user('t_mid')['zkl']));
            self::assertSame('0', (string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)', [hash('sha256', $params['once'])]));
        } finally {
            self::db()->query('DROP TRIGGER IF EXISTS eco06_honey_failure');
        }
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame('250', test_amount($this->user('t_mid')['med']));
        self::assertSame('5', test_amount($this->user('t_mid')['zkl']));
    }

    public function testRejectedAndInsufficientRequestsLeaveTokenUsable(): void
    {
        $path=$this->actions()[2];
        self::assertSame(403, $this->get(preg_replace('/&t=[a-f0-9]{64}/', '', $path).'&new_belt', false)['code']);
        self::assertSame(400, $this->get($path.'&new_belt', false)['code']);
        self::assertSame(403, $this->get(preg_replace('/&t=[a-f0-9]{64}/', '', $path), false)['code']);
        $this->setUser('t_mid', ['med'=>99]);
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame('99', test_amount($this->user('t_mid')['med']));
        self::assertSame('0', test_amount($this->user('t_mid')['zkl']));
        $this->setUser('t_mid', ['med'=>100]);
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame('0', test_amount($this->user('t_mid')['med']));
        self::assertSame('10', test_amount($this->user('t_mid')['zkl']));
    }
}
