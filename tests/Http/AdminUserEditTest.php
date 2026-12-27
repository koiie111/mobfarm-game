<?php

require_once __DIR__ . '/../../inc/lib/admin_audit.php';

final class AdminUserEditTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_admin');
        $this->extraHeaders = ['Referer: ' . TEST_BASE . '/?admin'];
    }

    public function testPartialEditChangesOnlySubmittedFieldAndAudits(): void
    {
        $before = $this->user('t_novice');
        $newMoney = (int)$before['money'] + 7;
        $this->post('?admin=users&edit=2', ['ok' => '1', 'money' => (string)$newMoney, 'labs' => '999'], false);
        $after = $this->user('t_novice');
        $this->assertSame($newMoney, (int)$after['money']);
        foreach (['rubies', 'rating', 'level', 'status', 'time'] as $field) $this->assertSame($before[$field], $after[$field], $field);
        $log = self::db()->query("SELECT one_value,two_value FROM admin_mod_log WHERE id_komu = 2 AND type = 'money_log' ORDER BY id DESC LIMIT 1")->fetch_assoc();
        $this->assertSame(admin_decimal_normalize((string)$before['money']), admin_decimal_normalize((string)$log['one_value']));
        $this->assertSame((string)$newMoney, admin_decimal_normalize((string)$log['two_value']));
    }

    public function testAuditUsesLockedBalanceAfterConcurrentChange(): void
    {
        $token = $this->csrfToken();
        $db = self::db();
        $db->begin_transaction();
        $db->query('SELECT id FROM kolhoz_user WHERE id = 2 FOR UPDATE');
        $ch = curl_init(TEST_BASE . '/?admin=users&edit=2');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $this->jar(), CURLOPT_TIMEOUT => 20,
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(['ok' => '1', 'money' => '777', 't' => $token]),
            CURLOPT_HTTPHEADER => ['Referer: ' . TEST_BASE . '/?admin']]);
        $multi = curl_multi_init();
        curl_multi_add_handle($multi, $ch);
        try {
            $waiting = false;
            $deadline = microtime(true) + 10;
            do {
                curl_multi_exec($multi, $running);
                $rows = $db->query('SHOW FULL PROCESSLIST');
                while ($row = $rows->fetch_assoc()) {
                    if (str_contains($row['Info'] ?? '', 'FROM `kolhoz_user` WHERE `id` =') && str_contains($row['Info'] ?? '', 'FOR UPDATE')) { $waiting = true; break; }
                }
                if (!$waiting) usleep(50000);
            } while (!$waiting && $running && microtime(true) < $deadline);
            $this->assertTrue($waiting, 'Редактор не дождался блокировки пользователя');
            $db->query('UPDATE kolhoz_user SET money = 123 WHERE id = 2');
            $db->commit();
            do { curl_multi_exec($multi, $running); if ($running) curl_multi_select($multi, 0.1); } while ($running);
            $this->assertSame(302, curl_getinfo($ch, CURLINFO_HTTP_CODE));
            $this->assertSame(777, (int)$this->user('t_novice')['money']);
            $log = $db->query("SELECT one_value,two_value FROM admin_mod_log WHERE id_komu = 2 AND type = 'money_log' ORDER BY id DESC LIMIT 1")->fetch_assoc();
            $this->assertSame('123', admin_decimal_normalize((string)$log['one_value']));
            $this->assertSame('777', admin_decimal_normalize((string)$log['two_value']));
        } finally {
            $db->rollback();
            curl_multi_remove_handle($multi, $ch);
        }
    }

    public function testInvalidFieldRollsBackAllChanges(): void
    {
        $before = $this->user('t_novice');
        $count = (int)$this->dbValue('SELECT COUNT(*) FROM admin_mod_log');
        $this->post('?admin=users&edit=2', ['ok' => '1', 'money' => '111', 'time' => 'invalid'], false);
        $after = $this->user('t_novice');
        $this->assertSame($before['money'], $after['money']);
        $this->assertSame($before['time'], $after['time']);
        $this->assertSame($count, (int)$this->dbValue('SELECT COUNT(*) FROM admin_mod_log'));
    }

    public function testDatabaseFailureRollsBackMoneyAndAudit(): void
    {
        $before = $this->user('t_novice');
        $count = (int)$this->dbValue('SELECT COUNT(*) FROM admin_mod_log');
        $this->assertTrue(self::db()->query('ALTER TABLE admin_mod_log RENAME COLUMN two_value TO test_hidden_value'));
        try {
            $this->post('?admin=users&edit=2', ['ok' => '1', 'money' => '111'], false);
            $after = $this->user('t_novice');
            $this->assertSame($before['money'], $after['money']);
            $this->assertSame($count, (int)$this->dbValue('SELECT COUNT(*) FROM admin_mod_log'));
        } finally {
            self::db()->query('ALTER TABLE admin_mod_log RENAME COLUMN test_hidden_value TO two_value');
        }
    }

    public function testNonAdminCannotSubmitEvenWithToken(): void
    {
        $this->newSession();
        $this->loginAs('t_mid');
        $before = $this->user('t_novice')['money'];
        $this->assertSame(403, $this->post('?admin=users&edit=2', ['ok' => '1', 'money' => '1'], false)['code']);
        $this->assertSame($before, $this->user('t_novice')['money']);
    }
}
