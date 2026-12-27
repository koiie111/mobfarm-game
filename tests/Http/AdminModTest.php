<?php

require_once __DIR__ . '/../../inc/lib/admin_audit.php';

final class AdminModTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_admin');
        $this->extraHeaders = ['Referer: ' . TEST_BASE . '/?admin'];
    }

    public function testViewAndAuditedMoneyUpdate(): void
    {
        $before=(int)$this->user('t_novice')['money'];
        $this->assertSame(200, $this->get('?admin_mod=2', false)['code']);
        $this->post('?admin_mod=2', ['money_submit' => 'OK', 'money_number' => '777'], false);
        $this->assertSame(777, (int)$this->user('t_novice')['money']);
        $row=self::db()->query("SELECT one_value,two_value FROM admin_mod_log WHERE id_komu = 2 AND type = 'money_log' ORDER BY id DESC LIMIT 1")->fetch_assoc();
        $this->assertSame((string)$before, admin_decimal_normalize((string)$row['one_value']));
        $this->assertSame('777', admin_decimal_normalize((string)$row['two_value']));
    }

    public function testInvalidAmountAndNonAdminCannotChangeMoney(): void
    {
        $before=$this->user('t_novice')['money'];
        $this->post('?admin_mod=2', ['money_submit' => 'OK', 'money_number' => 'не число'], false);
        $this->assertSame($before, $this->user('t_novice')['money']);
        $this->newSession();
        $this->loginAs('t_mid');
        $this->assertSame(403, $this->post('?admin_mod=2', ['money_submit' => 'OK', 'money_number' => '1'], false)['code']);
        $this->assertSame($before, $this->user('t_novice')['money']);
    }

    public function testCsrfAndAuditFailureLeaveBalanceUnchanged(): void
    {
        $before=$this->user('t_novice')['money'];
        $this->assertSame(403, $this->postRaw('?admin_mod=2', ['money_submit' => 'OK', 'money_number' => '1'], false)['code']);
        $this->assertSame($before, $this->user('t_novice')['money']);
        $this->assertTrue(self::db()->query('ALTER TABLE admin_mod_log RENAME COLUMN two_value TO test_hidden_value'));
        try {
            $this->post('?admin_mod=2', ['money_submit' => 'OK', 'money_number' => '1'], false);
            $this->assertSame($before, $this->user('t_novice')['money']);
        } finally {
            self::db()->query('ALTER TABLE admin_mod_log RENAME COLUMN test_hidden_value TO two_value');
        }
    }

    public function testLevelUpdateAuditsLevelAndRatingTogether(): void
    {
        $this->post('?admin_mod=2', ['level_submit' => 'OK', 'level_number' => '5'], false);
        $this->assertSame(5, (int)$this->user('t_novice')['level']);
        $this->assertSame(2, (int)$this->dbValue("SELECT COUNT(*) FROM admin_mod_log WHERE id_komu = 2 AND type IN ('level_log','rating_log')"));
    }
    public function testFractionalLevelThresholdDoesNotChangeLevel(): void
    {
        $db = self::db();
        $type = $db->query("SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_level' AND COLUMN_NAME='rating'")->fetch_row()[0];
        if ($type !== 'varchar') $db->query("ALTER TABLE kolhoz_level MODIFY rating VARCHAR(64) DEFAULT '0'");
        try {
            $db->query("UPDATE kolhoz_level SET rating = '1.5' WHERE id = 1");
            $before=$this->user('t_novice');
            $this->post('?admin_mod=2', ['level_submit' => 'OK', 'level_number' => '5'], false);
            $after=$this->user('t_novice');
            $this->assertSame($before['level'], $after['level']);
            $this->assertSame($before['rating'], $after['rating']);
        } finally {
            if ($type !== 'varchar') {
                $db->query("UPDATE kolhoz_level SET rating = '0' WHERE id = 1");
                $db->query('ALTER TABLE kolhoz_level MODIFY rating DECIMAL(65,0) NULL DEFAULT 0');
            }
        }
    }

}
