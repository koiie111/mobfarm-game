<?php

final class MailPrivacyTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['gardener'=>0, 'garden_time'=>0]);
        $this->setUser('t_rich', ['gardener'=>0, 'garden_time'=>0, 'ank_mails'=>2]);
    }

    public function testSenderCannotBypassFriendsOnlyByAddingRecipient(): void
    {
        $this->dbExec('INSERT INTO kolhoz_friends (id_user,id_ank) VALUES (3,4)');
        $this->loginAs('t_mid');
        $this->post('?mail&new_msg&ok', ['nick'=>'t_rich', 'msg'=>'Тест']);
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail'));
    }

    public function testRecipientMayAllowOwnFriend(): void
    {
        $this->dbExec('INSERT INTO kolhoz_friends (id_user,id_ank) VALUES (4,3)');
        $this->loginAs('t_mid');
        $response = $this->post('?mail&new_msg&ok', ['nick'=>'t_rich', 'msg'=>'Тест']);
        self::assertSame(200, $response['code']);
        self::assertSame(2, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail'));
    }

    public function testPrivacyFormKeepsCurrentMode(): void
    {
        $this->loginAs('t_rich');
        $body = $this->get('?p_mail')['body'];
        self::assertMatchesRegularExpression('/<option value="2"[^>]*selected/i', $body);
    }

    public function testInvalidPrivacyModeCannotOpenMailbox(): void
    {
        $this->loginAs('t_rich');
        $this->post('?p_mail', ['ank_mails'=>'3']);
        self::assertSame('2', (string)$this->user('t_rich')['ank_mails']);
    }

    public function testFailedPrivacyWriteKeepsStoredModeAndShowsSafe500(): void
    {
        $this->loginAs('t_rich');
        self::assertTrue(self::db()->query("ALTER TABLE kolhoz_user ADD CONSTRAINT reject_privacy_write CHECK (nick != 't_rich' OR ank_mails = '2')"), self::db()->error);
        try {
            $response = $this->post('?p_mail', ['ank_mails'=>'1'], false);
            self::assertSame(500, $response['code']);
            $body = $response['body'];
            self::assertSame('2', (string)$this->user('t_rich')['ank_mails']);
            self::assertStringContainsString('Что-то пошло не так', $body);
            self::assertStringNotContainsString('reject_privacy_write', $body);
        } finally {
            self::db()->query('ALTER TABLE kolhoz_user DROP CHECK reject_privacy_write');
        }
    }

    public function testArrayPrivacyModeCannotOpenMailbox(): void
    {
        $this->loginAs('t_rich');
        $this->post('?p_mail', ['ank_mails'=>['1']]);
        self::assertSame('2', (string)$this->user('t_rich')['ank_mails']);
    }

    public function testBlacklistOverridesFriendship(): void
    {
        $this->dbExec('INSERT INTO kolhoz_friends (id_user,id_ank) VALUES (4,3)');
        $this->dbExec('INSERT INTO kolhoz_blacklist (id_user,id_ank) VALUES (4,3)');
        $this->loginAs('t_mid');
        $this->post('?mail&new_msg&ok', ['nick'=>'t_rich', 'msg'=>'Тест']);
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail'));
    }

    public function testProtectedMailboxCannotBeOpenedByDirectSelection(): void
    {
        $this->prepareProtectedMailbox('t_rich');
        $response = $this->post('?mail_al', ['mail_al_submit'=>'ok', 'mail_al_id'=>'3']);
        self::assertStringNotContainsString('СЕКРЕТНЫЙ ТЕСТ', $response['body']);
        self::assertStringContainsString('защита почты', $response['body']);
    }

    public function testProtectedMailboxCannotBeOpenedByDirectGet(): void
    {
        $this->prepareProtectedMailbox('t_rich');
        $response = $this->get('?mail_al&mail_al_submit=3&t=' . $this->csrfToken());
        self::assertStringNotContainsString('СЕКРЕТНЫЙ ТЕСТ', $response['body']);
        self::assertStringContainsString('защита почты', $response['body']);
    }

    public function testProtectedMailboxCannotBeOpenedByCookie(): void
    {
        $this->prepareProtectedMailbox('t_rich');
        $this->setMailboxCookie(3);
        $response = $this->get('?mail_al');
        self::assertStringNotContainsString('СЕКРЕТНЫЙ ТЕСТ', $response['body']);
    }

    public function testProtectedMessageIdCannotBypassCookieGuard(): void
    {
        $this->prepareProtectedMailbox('t_rich');
        $id = (int)$this->dbValue('SELECT id FROM kolhoz_mail WHERE id_user=3 LIMIT 1');
        $this->setMailboxCookie(3);
        self::assertStringNotContainsString('СЕКРЕТНЫЙ ТЕСТ', $this->get('?mail_al&msg=' . $id)['body']);
    }

    public function testExpiredAdministrativeAccessDoesNotReadMailbox(): void
    {
        $this->prepareProtectedMailbox('t_rich');
        $this->setUser('t_rich', ['public_mail'=>1]);
        $this->setMailboxCookie(3);
        self::assertStringNotContainsString('СЕКРЕТНЫЙ ТЕСТ', $this->get('?mail_al')['body']);
    }

    public function testAccountOneKeepsExistingExemption(): void
    {
        $this->prepareProtectedMailbox('t_admin');
        $this->setMailboxCookie(3);
        self::assertStringContainsString('СЕКРЕТНЫЙ ТЕСТ', $this->get('?mail_al')['body']);
    }

    private function prepareProtectedMailbox(string $admin): void
    {
        $this->setUser('t_mid', ['mail_not_shit'=>time()+3600]);
        $this->setUser($admin, ['status'=>3, 'dostup'=>1, 'public_mail'=>time()+3600]);
        $this->dbExec("INSERT INTO kolhoz_mail (id_user,id_kont,msg,time,type,`read`) VALUES (3,0,'СЕКРЕТНЫЙ ТЕСТ',?,'to','1')", [time()]);
        $this->loginAs($admin);
    }

    private function setMailboxCookie(int $id): void
    {
        $host = (string)parse_url(TEST_BASE, PHP_URL_HOST);
        file_put_contents($this->jar(), "$host\tFALSE\t/\tFALSE\t0\tmail_al\t$id\n", FILE_APPEND);
    }
}
