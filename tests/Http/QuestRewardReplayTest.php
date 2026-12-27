<?php

final class QuestRewardReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>200, 'last_zadanie'=>5, 'rubies'=>100, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->dbExec('INSERT INTO zadaniy (id,id_plant,level,count,priz) VALUES (101,5,1,2,3),(102,5,1,3,7)');
        $this->dbExec("INSERT INTO kolhoz_warehouse (id_user,id_plant,count,arena,shop) VALUES (3,5,6,'0',0)");
        $this->loginAs('t_mid');
    }

    private function action(bool $all=false): string
    {
        $page=$this->get('?quest', false)['body'];
        preg_match("~href='(\\?quest&gotovo_all&quest_plant=5&once=[a-f0-9]{64}&t=[a-f0-9]{64})'~", $page, $match);
        self::assertNotEmpty($match);
        return $all ? $match[1] : str_replace('gotovo_all', 'gotovo', $match[1]);
    }

    private function stock(): string
    {
        return test_amount($this->dbValue('SELECT COALESCE(SUM(count),0) FROM kolhoz_warehouse WHERE id_user=3 AND id_plant=5 AND shop=0'));
    }

    public function testDuplicateRewardsAndReplayAcrossModes(): void
    {
        $path=$this->action();
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame('110', test_amount($this->user('t_mid')['rubies']));
        self::assertSame('1', $this->stock());
        self::assertSame(409, $this->get(str_replace('gotovo&', 'gotovo_all&', $path), false)['code']);
        self::assertSame('110', test_amount($this->user('t_mid')['rubies']));
        self::assertSame('1', $this->stock());
        $this->dbExec('UPDATE kolhoz_warehouse SET count=6 WHERE id_user=3 AND id_plant=5');
        self::assertSame(200, $this->get($this->action(true), false)['code']);
        self::assertSame('119', test_amount($this->user('t_mid')['rubies']));
        self::assertSame('0', $this->stock());
    }

    public function testSecondRewardFailureRollsBackFirstAndClaim(): void
    {
        $path=$this->action();
        parse_str((string)parse_url($path, PHP_URL_QUERY), $params);
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_quest_failure BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.rubies >= 110 AND NEW.rubies <> OLD.rubies THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END"));
        try {
            self::assertSame(500, $this->get($path, false)['code']);
            self::assertSame('100', test_amount($this->user('t_mid')['rubies']));
            self::assertSame('6', $this->stock());
            self::assertSame('0', (string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)', [hash('sha256', $params['once'])]));
        } finally {
            self::db()->query('DROP TRIGGER IF EXISTS eco06_quest_failure');
        }
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame('110', test_amount($this->user('t_mid')['rubies']));
        self::assertSame('1', $this->stock());
    }

    public function testChangedSelectionAndInvalidRequestsCannotSpend(): void
    {
        $path=$this->action();
        self::assertSame(403, $this->get(preg_replace('/&t=[a-f0-9]{64}/', '', $path).'&sort=1', false)['code']);
        self::assertSame(400, $this->get($path.'&sort=1', false)['code']);
        self::assertSame(400, $this->get(str_replace('quest_plant=5', 'quest_plant=05', $path), false)['code']);
        $this->setUser('t_mid', ['last_zadanie'=>6]);
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame('100', test_amount($this->user('t_mid')['rubies']));
        self::assertSame('6', $this->stock());
        $this->setUser('t_mid', ['last_zadanie'=>5]);
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame('110', test_amount($this->user('t_mid')['rubies']));
        self::assertSame('1', $this->stock());
    }
}
