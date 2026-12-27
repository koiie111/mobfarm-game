<?php
// GET-действия профиля: отказ сохраняет состояние, токен разрешает действие.
require_once __DIR__ . '/HttpTestCase.php';

final class CsrfGetProfileTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['gardener' => 0, 'garden_time' => 0]);
    }

    private function reject(string $path, string $sql): void
    {
        $before = $this->dbValue($sql);
        foreach (['', '&t=wrong'] as $token) {
            $this->assertSame(403, $this->get($path . $token, false)['code'], $path);
            $this->assertSame($before, $this->dbValue($sql), $path);
        }
    }

    private function act(string $path): void
    {
        $this->assertSame(200, $this->get($path . '&t=' . $this->csrfToken())['code']);
    }

    public function testSettingsToggles(): void
    {
        $this->loginAs('t_novice');
        foreach (['verh', 'polosa'] as $field) {
            $sql = "SELECT `$field` FROM kolhoz_user WHERE id = 2";
            $before = (int)$this->dbValue($sql);
            $this->reject('?settings&' . $field, $sql);
            $this->act('?settings&' . $field);
            $this->assertSame(1 - $before, (int)$this->dbValue($sql));
        }
    }

    public function testHistoryConfirmationAndCleanup(): void
    {
        $this->loginAs('t_mid');
        self::db()->query("INSERT INTO kolhoz_collective_history SET id_user = 3, id_who = 4, id_collective = 1, time = 1, type = 'in'");
        $path = '?user=3&history&clean';
        $rubies = (int)$this->user('t_mid')['rubies'];
        $confirmation = $this->get($path);
        $this->assertSame(200, $confirmation['code']);
        $this->assertMatchesRegularExpression('/history&clean&ok&t=[a-f0-9]{64}/', $this->decodedLinks($confirmation['body']));
        $this->assertSame($rubies, (int)$this->user('t_mid')['rubies']);
        $this->reject($path . '&ok', 'SELECT COUNT(*) FROM kolhoz_collective_history WHERE id_user = 3');
        $this->assertSame($rubies, (int)$this->user('t_mid')['rubies']);
        self::assertSame(1, preg_match('~href="(\?user=3&history&clean&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~', $this->decodedLinks($confirmation['body']), $match));
        $this->get($match[1]);
        self::assertSame(409, $this->get($match[1], false)['code']);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_history WHERE id_user = 3'));
        $this->assertSame($rubies - 100, (int)$this->user('t_mid')['rubies']);
    }

    public function testBanDeletion(): void
    {
        $this->loginAs('t_admin');
        self::db()->query("INSERT INTO kolhoz_ban SET id_user = 2, id_who = 1, msg = 'тест', time = 1, izg = '0'");
        $id = (int)self::db()->insert_id;
        $path = '?user=2&bans&delete=' . $id;
        $this->assertMatchesRegularExpression('/bans&delete=' . $id . '&t=[a-f0-9]{64}/', $this->get('?user=2&bans')['body']);
        $this->reject($path, 'SELECT COUNT(*) FROM kolhoz_ban');
        $this->act($path);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ban'));
    }

    public function testInvite(): void
    {
        $this->loginAs('t_mid');
        $this->setUser('t_novice', ['level' => 10]);
        $path = '?user=2&inct';
        $this->assertMatchesRegularExpression('/user=2&inct&t=[a-f0-9]{64}/', $this->get('?user=2')['body']);
        $this->reject($path, 'SELECT COUNT(*) FROM kolhoz_collective_invite');
        $this->act($path);
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_invite WHERE id_user = 2'));
    }

    public function testCollectiveRole(): void
    {
        $this->loginAs('t_mid');
        $roles = $this->get('?user=4&status_ct');
        $this->assertSame(200, $roles['code']);
        $this->assertMatchesRegularExpression('/status_ct=4&t=[a-f0-9]{64}/', $roles['body']);
        $path = '?user=4&status_ct=4';
        $sql = 'SELECT status FROM kolhoz_collective_user WHERE id_user = 4';
        $this->reject($path, $sql);
        $this->act($path);
        $this->assertSame(4, (int)$this->dbValue($sql));
    }

    public function testChairmanConfirmation(): void
    {
        $this->loginAs('t_mid');
        $path = '?user=4&status_ct=1';
        $sql = 'SELECT status FROM kolhoz_collective_user WHERE id_user = 4';
        $confirmation = $this->get($path);
        $this->assertSame(200, $confirmation['code']);
        $this->assertMatchesRegularExpression('/status_ct=1&ok&t=[a-f0-9]{64}/', $this->decodedLinks($confirmation['body']));
        $this->assertSame(7, (int)$this->dbValue($sql));
        $this->reject($path . '&ok', $sql);
        $this->act($path . '&ok');
        $this->assertSame(1, (int)$this->dbValue($sql));
        $this->assertSame(2, (int)$this->dbValue('SELECT status FROM kolhoz_collective_user WHERE id_user = 3'));
    }

    public function testExclusionConfirmation(): void
    {
        $this->loginAs('t_mid');
        $path = '?user=4&status_ct=0';
        $sql = 'SELECT COUNT(*) FROM kolhoz_collective_user WHERE id_user = 4';
        $confirmation = $this->get($path);
        $this->assertSame(200, $confirmation['code']);
        $this->assertMatchesRegularExpression('/status_ct=0&ok&t=[a-f0-9]{64}/', $this->decodedLinks($confirmation['body']));
        $this->assertSame(1, (int)$this->dbValue($sql));
        $this->reject($path . '&ok', $sql);
        $this->act($path . '&ok');
        $this->assertSame(0, (int)$this->dbValue($sql));
    }

    public function testAdminRoleAndAccess(): void
    {
        $this->loginAs('t_admin');
        foreach (['status' => 'status', 'adm' => 'dostup'] as $param => $field) {
            $path = '?user=2&' . $param . '=1';
            $sql = "SELECT `$field` FROM kolhoz_user WHERE id = 2";
            $roles = $this->get('?user=2&' . $param);
            $this->assertSame(200, $roles['code']);
            $this->assertMatchesRegularExpression('/' . $param . '=1&t=[a-f0-9]{64}/', $roles['body']);
            $this->reject($path, $sql);
            $this->act($path);
            $this->assertSame(1, (int)$this->dbValue($sql));
        }
    }

    public function testFriendAndBlacklist(): void
    {
        $this->loginAs('t_novice');
        foreach (['friend' => 'kolhoz_friends', 'blacklist' => 'kolhoz_blacklist'] as $param => $table) {
            $path = '?user=4&' . $param;
            $sql = "SELECT COUNT(*) FROM `$table` WHERE id_user = 2 AND id_ank = 4";
            $this->reject($path, $sql);
            $this->act($path);
            $this->assertSame(1, (int)$this->dbValue($sql));
            $this->reject($path, $sql);
            $this->act($path);
            $this->assertSame(0, (int)$this->dbValue($sql));
        }
    }

    public function testTokenDoesNotGrantAdminRights(): void
    {
        $this->loginAs('t_novice');
        $this->act('?user=4&status=3');
        $this->act('?user=4&adm=1');
        $this->assertSame(0, (int)$this->user('t_rich')['status']);
        $this->assertSame(0, (int)$this->user('t_rich')['dostup']);
        $this->act('?user=4&status_ct=1&ok');
        $this->assertSame(7, (int)$this->dbValue('SELECT status FROM kolhoz_collective_user WHERE id_user = 4'));
    }
}
