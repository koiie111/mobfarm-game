<?php

final class MineEnergyReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>99, 'bomber'=>1, 'magnet'=>1, 'energi'=>'1.00', 'rating'=>0, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->dbExec("INSERT INTO kolhoz_quarry (id,name,`count`,cena,rating,time) VALUES (1,'Камень',10,100,1,600)");
        $this->dbExec('INSERT INTO kolhoz_mine (id,id_user,id_plant2,bomb,time) VALUES (1,3,0,0,0),(2,3,0,0,0),(3,3,1,1,0),(4,2,0,0,0)');
        $this->loginAs('t_mid');
    }

    private function link(string $action): string
    {
        $body = $this->get('?mymine', false)['body'];
        preg_match("~href='(\\?mymine&".$action."[^']*)'~", $body, $match);
        self::assertArrayHasKey(1, $match);
        return html_entity_decode($match[1]);
    }

    private function snapshot(): array
    {
        $user=$this->user('t_mid');
        return [$user['energi'], $user['rating'], $user['cook_mas'],
            self::db()->query('SELECT * FROM kolhoz_mine ORDER BY id')->fetch_all(MYSQLI_ASSOC),
            self::db()->query('SELECT * FROM kolhoz_storage ORDER BY id')->fetch_all(MYSQLI_ASSOC),
            $this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim')];
    }

    public static function actions(): array
    {
        return [['bomb_all', 'bomber'], ['magnet_all', 'magnet']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('actions')]
    public function testRevokedSkillDoesNotExecute(string $action, string $skill): void
    {
        $path=$this->link($action);
        $this->setUser('t_mid', [$skill=>0]);
        $before=$this->snapshot();
        $this->get($path, false);
        self::assertSame($before, $this->snapshot(), $action);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('actions')]
    public function testOldLinkCannotExecuteNewCycle(string $action, string $skill): void
    {
        $path=$this->link($action);
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame(409, $this->get($path, false)['code']);
        if ($action === 'bomb_all') $this->dbExec('UPDATE kolhoz_mine SET bomb=0 WHERE id IN (1,2)');
        else $this->dbExec('UPDATE kolhoz_mine SET id_plant2=1,bomb=1,time=0 WHERE id=3');
        $before=$this->snapshot();
        self::assertSame(409, $this->get($path, false)['code'], $action);
        self::assertSame($before, $this->snapshot(), $action);
        self::assertSame(200, $this->get($this->link($action), false)['code']);
        self::assertSame('0.60', $this->user('t_mid')['energi']);
    }
    #[\PHPUnit\Framework\Attributes\DataProvider('actions')]
    public function testRollbackRetryAndEnergyBoundary(string $action, string $skill): void
    {
        if ($action === 'magnet_all') $this->dbExec('UPDATE kolhoz_mine SET id_plant2=1,bomb=1 WHERE id=2');
        $this->setUser('t_mid', ['energi'=>'0.10']);
        $path=$this->link($action);
        $before=$this->snapshot();
        self::assertTrue(self::db()->query("CREATE TRIGGER mine_energy_fail BEFORE UPDATE ON kolhoz_mine FOR EACH ROW IF OLD.id=2 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test'; END IF"));
        try {
            self::assertSame(500, $this->get($path, false)['code']);
            self::assertSame($before, $this->snapshot());
        } finally {
            self::db()->query('DROP TRIGGER IF EXISTS mine_energy_fail');
        }
        self::assertSame(200, $this->get($path, false)['code']);
        self::assertSame('-0.10', $this->user('t_mid')['energi']);
        $after=$this->snapshot();
        self::assertSame($before[3][3], $after[3][3]);
        if ($action === 'bomb_all') self::assertSame($before[3][2], $after[3][2]);
        else self::assertSame($before[3][0], $after[3][0]);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('actions')]
    public function testConcurrentSessionsApplyOnlyOnce(string $action, string $skill): void
    {
        $first=$this->link($action);
        $jar=tempnam(sys_get_temp_dir(), 'mine-energy-');
        $multi=curl_multi_init();
        $handles=[];
        try {
            self::assertTrue(copy($this->jar(), $jar));
            $this->newSession();
            $this->loginAs('t_mid');
            $second=$this->link($action);
            self::assertNotSame(file_get_contents($jar), file_get_contents($this->jar()));
            self::assertTrue(self::db()->query('CREATE TRIGGER mine_energy_delay BEFORE UPDATE ON kolhoz_mine FOR EACH ROW DO SLEEP(0.15)'));
            foreach ([[$first,$jar], [$second,$this->jar()]] as [$path,$cookie]) {
                $handle=curl_init(TEST_BASE.'/'.$path);
                curl_setopt_array($handle, [CURLOPT_COOKIEFILE=>$cookie, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>15]);
                curl_multi_add_handle($multi, $handle);
                $handles[]=$handle;
            }
            do {
                self::assertSame(CURLM_OK, curl_multi_exec($multi, $running));
                if ($running) curl_multi_select($multi, 0.2);
            } while ($running);
            foreach ($handles as $handle) {
                self::assertSame('', curl_error($handle));
                self::assertContains(curl_getinfo($handle, CURLINFO_HTTP_CODE), [200, 302]);
            }
            self::assertSame('0.80', $this->user('t_mid')['energi']);
            $mines=$this->snapshot()[3];
            if ($action === 'bomb_all') self::assertSame(['1','1','1','0'], array_column($mines, 'bomb'));
            else self::assertSame(['0','0','0','0'], array_column($mines, 'id_plant2'));
        } finally {
            foreach ($handles as $handle) curl_multi_remove_handle($multi, $handle);
            curl_multi_close($multi);
            unlink($jar);
            self::db()->query('DROP TRIGGER IF EXISTS mine_energy_delay');
        }
    }
}
