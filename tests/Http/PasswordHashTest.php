<?php
// SEC-02: вход обновляет старый хеш; регистрация и смена пароля хранят современные хеши.

final class PasswordHashTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
    }

    public function testLegacyLoginUpgradesHashAndSecondLoginWorks(): void
    {
        $this->assertSame(md5('test'), $this->user('t_mid')['password']);
        $this->assertStringContainsString('myfarm', $this->loginAs('t_mid')['url']);
        $hash = $this->user('t_mid')['password'];
        $this->assertTrue(password_verify('test', $hash));
        $this->assertNotSame(md5('test'), $hash);
        $this->get('?outlogin=' . $this->csrfToken());
        $this->assertStringContainsString('myfarm', $this->loginAs('t_mid')['url']);
        $this->assertSame($hash, $this->user('t_mid')['password']);
    }

    public function testLongLegacyPasswordKeepsItsSuffixAfterUpgrade(): void
    {
        $plain = str_repeat('界', 24) . '123456';
        $this->setUser('t_mid', ['password' => md5($plain)]);
        $this->assertStringContainsString('myfarm', $this->loginAs('t_mid', $plain)['url']);
        $hash = $this->user('t_mid')['password'];
        $this->assertTrue(password_verify($plain, $hash));
        $this->assertFalse(password_verify(str_repeat('界', 24) . '654321', $hash));
        $this->get('?outlogin=' . $this->csrfToken());
        $this->assertStringContainsString('myfarm', $this->loginAs('t_mid', $plain)['url']);
        $this->assertSame($hash, $this->user('t_mid')['password']);
    }

    public function testWrongPasswordAndUnknownNickHaveSameError(): void
    {
        $before = $this->user('t_mid')['password'];
        foreach (['t_mid', "no_such' OR 1=1 --"] as $nick) {
            $r = $this->loginAs($nick, 'wrong');
            $this->assertStringContainsString('Неверный ник или пароль', $r['body']);
            $this->assertStringContainsString('name="nick"', $r['body']);
        }
        $this->assertSame($before, $this->user('t_mid')['password']);
    }

    public function testLoginRehashesOldBcryptCost(): void
    {
        $hash = password_hash('test', PASSWORD_BCRYPT, ['cost' => 4]);
        $this->setUser('t_mid', ['password' => $hash]);
        $this->assertStringContainsString('myfarm', $this->loginAs('t_mid')['url']);
        $updated = $this->user('t_mid')['password'];
        $this->assertNotSame($hash, $updated);
        $this->assertTrue(password_verify('test', $updated));
        $this->assertFalse(password_needs_rehash($updated, PASSWORD_DEFAULT));
    }

    public function testRegistrationStoresModernHash(): void
    {
        $r = $this->post('?reG', [
            'nick' => 't_newuser', 'password' => 'secret123', 'password2' => 'secret123',
            'email' => 'newuser@example.test', 'pol' => 1, 'id' => 0,
        ]);
        $this->assertStringContainsString('myfarm', $r['url']);
        $this->assertTrue(password_verify('secret123', $this->user('t_newuser')['password']));
        $this->get('?outlogin=' . $this->csrfToken());
        $this->assertStringContainsString('myfarm', $this->loginAs('t_newuser', 'secret123')['url']);
    }

    public function testPasswordChangeChecksCurrentPasswordAndStoresHash(): void
    {
        $this->loginAs('t_mid');
        $data = [
            'mdp' => $this->csrfToken(), 'oldpassword' => 'wrong', 'password' => 'newsecret123',
            'password2' => 'newsecret123', 'pol' => 1, 'mail' => 0, 'panel' => 1,
            'panelverh' => 1, 'polosa' => 1, 'invitect' => 0,
        ];
        $before = $this->user('t_mid')['password'];
        $this->assertStringContainsString('Старый пароль введён неверно', $this->post('?settings', $data)['body']);
        $this->assertSame($before, $this->user('t_mid')['password']);
        $data['oldpassword'] = 'test';
        $this->post('?settings', $data);
        $this->assertTrue(password_verify('newsecret123', $this->user('t_mid')['password']));
        $this->get('?outlogin=' . $this->csrfToken());
        $this->assertStringContainsString('Неверный ник или пароль', $this->loginAs('t_mid', 'test')['body']);
        $this->assertStringContainsString('myfarm', $this->loginAs('t_mid', 'newsecret123')['url']);
    }

    public function testSessionTokenDoesNotExposeHashAndAutologinIsNotGenerated(): void
    {
        $this->setUser('t_mid', ['autologin' => '']);
        $this->loginAs('t_mid');
        $hash = $this->user('t_mid')['password'];
        for ($i = 0; $i < 26; $i++) {
            $r = $this->get('?settings');
        }
        $this->assertStringNotContainsString(md5($hash), $r['body']);
        $this->assertStringNotContainsString($hash, $r['body']);
        $this->assertStringContainsString('name="mdp" value="' . $this->csrfToken() . '"', $r['body']);
        $this->assertSame('', $this->user('t_mid')['autologin']);
    }

    public function testMigrationStopsBeforeDdlIfNicksDuplicate(): void
    {
        $db = self::db();
        $this->assertTrue($db->query('ALTER TABLE `kolhoz_user` DROP INDEX `unique_nick`, MODIFY `password` VARCHAR(32) DEFAULT NULL'));
        $this->assertTrue($db->query("UPDATE `kolhoz_user` SET `nick` = 't_mid' WHERE `nick` = 't_rich'"));
        $migration = require __DIR__ . '/../../migrations/0002_password_hash.php';
        try {
            $migration($db);
            $this->fail('Миграция должна остановиться до DDL');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('дубликаты ников', $e->getMessage());
        }
        $this->assertSame('32', (string)$this->dbValue("SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.columns WHERE TABLE_SCHEMA = 'kolhoz_test' AND TABLE_NAME = 'kolhoz_user' AND COLUMN_NAME = 'password'"));
    }

    public function testNickIndexIsUnique(): void
    {
        $this->assertFalse(self::db()->query("UPDATE `kolhoz_user` SET `nick` = 't_mid' WHERE `nick` = 't_rich'"));
        $this->assertSame(1062, self::db()->errno);
    }
}
