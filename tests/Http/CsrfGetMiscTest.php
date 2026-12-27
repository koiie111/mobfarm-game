<?php
// SEC-05.17: остальные достижимые GET-действия (дом, кот, червяки, госконкурс, журнал) требуют токен сессии.

final class CsrfGetMiscTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', [
            'level' => 99, 'rubies' => 1000, 'money' => 100000000,
            'house' => 0, 'nail' => 1000, 'board' => 1000, 'brick' => 1000, 'voilok' => 1000, 'cherv' => 5,
        ]);
        $this->loginAs('t_mid');
    }

    private function token(): string
    {
        return '&t=' . $this->csrfToken();
    }

    private function state(): array
    {
        $u = $this->user('t_mid');
        return [$u['money'], $u['rubies'], $u['house'], $u['nail'], $u['board'], $u['cherv'], $u['goscomp'], $u['time_shmel']];
    }

    private function reject(string $path): void
    {
        $state = $this->state();
        foreach (['', '&t=invalid'] as $token) {
            $this->assertSame(403, $this->get($path . $token, false)['code'], $path);
            $this->assertSame($state, $this->state(), $path);
        }
    }

    public function testHouseUpgrade(): void
    {
        $this->reject('?house&level=ok');
        $this->assertMatchesRegularExpression('/\?house&level=ok&t=[0-9a-f]{64}/', $this->get('?house')['body']);
        $this->get('?house&level=ok' . $this->token(), false);
        $this->assertSame('1', $this->user('t_mid')['house']);
    }

    public function testCatFeeding(): void
    {
        $this->reject('?kot&start=1');
        $page=$this->get('?kot')['body'];
        $this->assertMatchesRegularExpression('/\?kot&start=1&t=[0-9a-f]{64}&once=[0-9a-f]{64}/', $this->decodedLinks($page));
        preg_match('/[&?]once=([a-f0-9]{64})/', $page, $token);
        $this->assertNotEmpty($token);
        $this->get('?kot&start=1' . $this->token() . '&once=' . $token[1], false);
        $this->assertNotSame('100000000', $this->user('t_mid')['money']);
    }

    public function testWormsAndShooting(): void
    {
        $this->reject('?rib&cherv');
        $this->reject('?rib&go');
        $page=$this->get('?rib',false)['body'];
        preg_match("~href=['\"](\?rib&cherv&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$this->decodedLinks($page),$link);
        $this->assertNotEmpty($link);
        $this->get($link[1], false);
        $this->assertSame('985', $this->user('t_mid')['rubies']);
        $this->assertSame('20', $this->user('t_mid')['cherv']);
    }

    public function testStateCompetitionJoin(): void
    {
        $this->reject('?comp&in&select=5&ok');
        $page=$this->decodedLinks($this->get('?comp&in&select=5')['body']);
        preg_match("~href=['\"](\\?comp&in&select=5&order=[0-9]+&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        $this->get($match[1], false);
        $this->assertSame('1', $this->user('t_mid')['goscomp']);
        $this->assertSame('980', $this->user('t_mid')['rubies']);
    }

    public function testJournalClean(): void
    {
        self::db()->query("INSERT INTO jurnal (id_user, msg, `read`, time) VALUES ({$this->user('t_mid')['id']}, 'x', 1, 1)");
        foreach (['', '&t=invalid'] as $token) {
            $this->assertSame(403, $this->get('?jurnal&clean' . $token, false)['code']);
            $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM jurnal'));
        }
        $this->assertMatchesRegularExpression('/\?jurnal&clean&t=[0-9a-f]{64}/', $this->get('?jurnal')['body']);
        $this->get('?jurnal&clean' . $this->token(), false);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM jurnal'));
    }
}
