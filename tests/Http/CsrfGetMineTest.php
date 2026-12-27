<?php
// SEC-05.08: синтетический каталог используется только для проверки шахты.
final class CsrfGetMineTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        self::db()->query("INSERT INTO kolhoz_quarry (id,name,`count`,cena) VALUES (1,'Тестовый ресурс',1,1)");
        self::db()->query('INSERT INTO kolhoz_mine (id_user) VALUES (3)');
        $this->loginAs('t_mid');
        $this->setUser('t_mid', ['level' => 99, 'rubies' => 100000]);
    }

    public function testActionsRejectMissingAndInvalidTokens(): void
    {
        $before = self::db()->query('SELECT * FROM kolhoz_mine')->fetch_all(MYSQLI_ASSOC);
        foreach (['gos', 'bomb=1', 'bomb_all', 'magnet=1', 'magnet_all', 'hat_work=1&select=1',
            'hat_work_all', 'change_mine&select=1', 'new_mine&ok', 'clean_mine&ok'] as $action) {
            foreach (['', '&t=invalid'] as $token) {
                $this->assertSame(403, $this->get('?mymine&' . $action . $token, false)['code'], $action);
                $this->assertSame($before, self::db()->query('SELECT * FROM kolhoz_mine')->fetch_all(MYSQLI_ASSOC));
                $this->assertSame('100000', $this->user('t_mid')['rubies']);
            }
        }
    }

    public function testBombWorksWithTokenFromPage(): void
    {
        $body = $this->get('?mymine')['body'];
        preg_match('/href=[\'"](\?mymine&bomb=1&once=[0-9a-f]{64}&t=[0-9a-f]{64})[\'"]/', $body, $match);
        $this->assertNotEmpty($match);
        $this->get($match[1]);
        $this->assertSame(1, (int)$this->dbValue('SELECT bomb FROM kolhoz_mine WHERE id = 1'));
    }

    public function testPurchaseConfirmationAndValidToken(): void
    {
        self::db()->query('INSERT INTO kolhoz_mine (id_user) VALUES (3), (3), (3)');
        $body = $this->get('?mymine&new_mine')['body'];
        preg_match('/href="(\?mymine&new_mine&ok&once=[0-9a-f]{64}&t=[0-9a-f]{64})"/', $body, $match);
        $this->assertNotEmpty($match);
        $this->get($match[1]);
        $this->assertSame(5, $this->dbValue('SELECT COUNT(*) FROM kolhoz_mine WHERE id_user = 3'));
        $this->assertSame('99990', $this->user('t_mid')['rubies']);
    }

    public function testCleanConfirmationAndValidToken(): void
    {
        $body = $this->get('?mymine&clean_mine')['body'];
        preg_match('/href="(\?mymine&clean_mine&ok&t=[0-9a-f]{64}&once=[0-9a-f]{64})"/', $body, $match);
        $this->assertNotEmpty($match);
        self::db()->query('UPDATE kolhoz_mine SET id_plant2 = 1');
        $this->get($match[1]);
        $this->assertSame(0, $this->dbValue('SELECT id_plant2 FROM kolhoz_mine WHERE id = 1'));
    }

    public function testForeignMineIsNotChangedByIdOrMassAction(): void
    {
        $other = (int)$this->user('t_rich')['id'];
        $this->dbExec('INSERT INTO kolhoz_mine (id_user, id_plant2, bomb) VALUES (?, 1, 0)', [$other]);
        $foreign = (int)self::db()->insert_id;
        $token = '&t=' . $this->csrfToken();

        $body=$this->get('?mymine',false)['body'];
        preg_match('/href=[\'"](\?mymine&bomb=1&once=[0-9a-f]{64}&t=[0-9a-f]{64})[\'"]/', $body, $bomb);
        self::assertNotEmpty($bomb);
        $this->get(str_replace('bomb=1','bomb='.$foreign,$bomb[1]));
        $body=$this->get('?mymine&clean_mine')['body'];
        preg_match('/href="(\?mymine&clean_mine&ok&t=[0-9a-f]{64}&once=[0-9a-f]{64})"/', $body, $match);
        $this->assertNotEmpty($match);
        $this->get($match[1]);

        $this->assertSame(0, (int)$this->dbValue('SELECT bomb FROM kolhoz_mine WHERE id = ?', [$foreign]));
        $this->assertSame(1, (int)$this->dbValue('SELECT id_plant2 FROM kolhoz_mine WHERE id = ?', [$foreign]));
    }
}
