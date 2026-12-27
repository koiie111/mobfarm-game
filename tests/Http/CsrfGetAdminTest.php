<?php
// Админские GET-действия: отказ без токена сохраняет данные.
require_once __DIR__ . '/HttpTestCase.php';

final class CsrfGetAdminTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_admin');
    }

    private function reject(string $path, string $sql): void
    {
        $before = $this->dbValue($sql);
        foreach (['', '&t=wrong'] as $token) {
            $this->assertSame(403, $this->get($path . $token, false)['code'], $path);
            $this->assertSame($before, $this->dbValue($sql), $path);
        }
    }

    public function testMaintenance(): void
    {
        $this->extraHeaders = ['Referer: ' . TEST_BASE . '/?admin'];
        $this->assertMatchesRegularExpression('/teh_on&t=[a-f0-9]{64}/', $this->get('?admin')['body']);
        foreach (['teh_on' => 1, 'teh_off' => 0] as $action => $value) {
            $this->reject('?admin&' . $action, 'SELECT teh FROM adminka WHERE id = 1');
            $this->assertSame(200, $this->get('?admin&' . $action . '&t=' . $this->csrfToken())['code']);
            $this->assertSame($value, (int)$this->dbValue('SELECT teh FROM adminka WHERE id = 1'));
        }
    }

    public function testDeletionGuards(): void
    {
        foreach (['plants', 'pets', 'fish', 'trees', 'recipes', 'soils', 'users', 'collectives', 'levels', 'gifts', 'gos', 'spam', 'spam_log'] as $module) {
            $this->reject('?admin=' . $module . '&del=999999&ok', 'SELECT COUNT(*) FROM kolhoz_user');
        }
    }

    public function testUserDeletionConfirmation(): void
    {
        $path = '?admin=users&del=4';
        $this->assertMatchesRegularExpression('/del=4&ok&t=[a-f0-9]{64}/', $this->decodedLinks($this->get($path)['body']));
        $sql = 'SELECT COUNT(*) FROM kolhoz_user WHERE id = 4';
        $this->reject($path . '&ok', $sql);
        $this->assertSame(200, $this->get($path . '&ok&t=' . $this->csrfToken())['code']);
        $this->assertSame(0, (int)$this->dbValue($sql));
    }

    public function testCleaner(): void
    {
        self::db()->query('INSERT INTO kolhoz_ground SET id_user = 999999');
        $path = '?admin=cleaner&myfarm_inf';
        $this->assertMatchesRegularExpression('/del=all&t=[a-f0-9]{64}/', $this->get($path)['body']);
        $sql = 'SELECT COUNT(*) FROM kolhoz_ground WHERE id_user = 999999';
        $this->reject($path . '&del=all', $sql);
        $this->assertSame(200, $this->get($path . '&del=all&t=' . $this->csrfToken())['code']);
        $this->assertSame(0, (int)$this->dbValue($sql));
    }

    public function testAnnouncementAndGrants(): void
    {
        $this->reject('?admin=obyv&save', 'SELECT COUNT(*) FROM obyv');
        foreach (['mon_user', 'mon_collec', 'rub_user', 'rub_collec', 'zkl_user', 'euro_user'] as $action) {
            $this->assertSame(200, $this->get('?admin=podarok&' . $action)['code']);
            $this->reject('?admin=podarok&' . $action . '=ok', 'SELECT money FROM kolhoz_user WHERE id = 2');
        }
    }

    public function testSpamReadGuard(): void
    {
        $this->assertTrue(self::db()->query("INSERT INTO spam_list SET id_user = 2, msg = 'Тест', msg_ban = 'Тест'"));
        $id = (int)self::db()->insert_id;
        $sql = 'SELECT `read` FROM spam_list WHERE id = ' . $id;
        $this->assertMatchesRegularExpression('/white=' . $id . '&t=[a-f0-9]{64}/', $this->get('?admin=spam_log')['body']);
        $this->reject('?admin=spam_log&white=' . $id, $sql);
        $this->assertSame(200, $this->get('?admin=spam_log&white=' . $id . '&t=' . $this->csrfToken())['code']);
        $this->assertSame(1, (int)$this->dbValue($sql));
        $this->reject('?admin=spam_log&del=' . $id . '&ok', 'SELECT COUNT(*) FROM spam_list');
        $this->assertSame(200, $this->get('?admin=spam_log&del=' . $id . '&ok&t=' . $this->csrfToken())['code']);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM spam_list'));
    }

    public function testGrantAndAnnouncementWithToken(): void
    {
        $this->extraHeaders = ['Referer: ' . TEST_BASE . '/?admin'];
        $before = (int)$this->dbValue('SELECT money FROM kolhoz_user WHERE id = 2');
        $this->assertSame(200, $this->post('?admin=podarok&mon_user=ok', ['money' => 7])['code']);
        $this->assertSame($before + 7, (int)$this->dbValue('SELECT money FROM kolhoz_user WHERE id = 2'));
        $log = self::db()->query("SELECT id_user, id_komu, one_value, two_value FROM admin_mod_log WHERE type = 'money_log' AND id_komu = 2 ORDER BY id DESC LIMIT 1")->fetch_assoc();
        $this->assertSame((int)$this->user('t_admin')['id'], (int)$log['id_user']);
        $this->assertSame($before, (int)$log['one_value']);
        $this->assertSame($before + 7, (int)$log['two_value']);
        $this->assertStringContainsString('Журнал изменений ресурсов', $this->get('?admin')['body']);
        $this->assertStringContainsString('money_log', $this->get('?admin_mod=0&log')['body']);
        $before = (int)$this->dbValue('SELECT COUNT(*) FROM obyv');
        $this->assertSame(200, $this->post('?admin=obyv&save', [
            'name' => 'Тест', 'opis' => 'Тестовое объявление', 'ssylka' => '', 'dostup' => 1,
        ])['code']);
        $this->assertSame($before + 1, (int)$this->dbValue('SELECT COUNT(*) FROM obyv'));
    }

    public function testTokenDoesNotGrantAdminAccess(): void
    {
        $this->get('?outlogin=' . $this->csrfToken());
        $this->loginAs('t_novice');
        $before = $this->dbValue('SELECT COUNT(*) FROM kolhoz_user WHERE id = 4');
        $this->assertSame(403, $this->get('?admin=users&del=4&ok&t=' . $this->csrfToken())['code']);
        $this->assertSame($before, $this->dbValue('SELECT COUNT(*) FROM kolhoz_user WHERE id = 4'));
    }

    public function testMailSelection(): void
    {
        $this->setUser('t_admin', ['public_mail' => time() + 3600]);
        foreach (['', '&t=wrong'] as $token) {
            $r = $this->get('?mail_al&mail_al_submit=4' . $token, false);
            $this->assertSame(403, $r['code']);
            $this->assertStringNotContainsString('Set-Cookie: mail_al=', $r['headers']);
        }
        $r = $this->get('?mail_al&mail_al_submit=4&t=' . $this->csrfToken(), false);
        $this->assertSame(200, $r['code']);
        $this->assertStringContainsString('Set-Cookie: mail_al=4;', $r['headers']);
    }
}
