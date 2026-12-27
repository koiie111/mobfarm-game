<?php

final class AdminCollectiveEditTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_admin');
        $this->extraHeaders = ['Referer: ' . TEST_BASE . '/?admin'];
    }

    public function testDisabledAddRejectsMultipartBeforeWrites(): void
    {
        $list = $this->get('?admin=collectives');
        self::assertStringNotContainsString('&add', $list['body']);
        $users = (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_user');
        $collectives = (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective');
        self::assertSame(404, $this->get('?admin=collectives&add', false)['code']);
        $tmp = tempnam(sys_get_temp_dir(), 'collective-upload-');
        self::assertIsString($tmp);
        file_put_contents($tmp, 'synthetic image');
        try {
            $ch = curl_init(TEST_BASE . '/?admin=collectives&add');
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_COOKIEJAR=>$this->jar(),
                CURLOPT_COOKIEFILE=>$this->jar(), CURLOPT_REFERER=>TEST_BASE . '/?admin', CURLOPT_POST=>true,
                CURLOPT_POSTFIELDS=>['t'=>$this->csrfToken(), 'ok'=>'1', 'name'=>'test', 'cena'=>'10',
                    'level'=>'1', 'rating'=>'1', 'time'=>'1', 'inc'=>new CURLFile($tmp, 'image/png', 'test.png')]]);
            $body=curl_exec($ch);
            self::assertNotFalse($body);
            self::assertSame(404, curl_getinfo($ch, CURLINFO_RESPONSE_CODE));
            unset($ch);
        } finally { unlink($tmp); }
        self::assertSame($users, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_user'));
        self::assertSame($collectives, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective'));
        $this->newSession();
        $this->loginAs('t_mid');
        self::assertSame(403, $this->get('?admin=collectives&add', false)['code']);
    }

    public function testPartialUpdatePreservesOtherFieldsAndAudits(): void
    {
        $before=self::db()->query('SELECT * FROM kolhoz_collective WHERE id = 1')->fetch_assoc();
        $this->post('?admin=collectives&edit=1', ['ok' => '1', 'money' => '777'], false);
        $after=self::db()->query('SELECT * FROM kolhoz_collective WHERE id = 1')->fetch_assoc();
        $this->assertSame(777, (int)$after['money']);
        foreach (['rubies','rating','level','name'] as $field) $this->assertSame($before[$field], $after[$field], $field);
        $log=self::db()->query("SELECT one_value,two_value FROM admin_mod_log WHERE id_komu = 1 AND type = 'c_money_log' ORDER BY id DESC LIMIT 1")->fetch_assoc();
        $this->assertSame((string)$before['money'], (string)$log['one_value']);
        $this->assertSame('777', (string)$log['two_value']);
    }

    public function testEachBalanceHasOwnAuditEntry(): void
    {
        $this->post('?admin=collectives&edit=1', ['ok' => '1', 'money' => '101', 'rubies' => '202', 'rating' => '303'], false);
        $this->assertSame(3, (int)$this->dbValue("SELECT COUNT(*) FROM admin_mod_log WHERE id_komu = 1 AND type IN ('c_money_log','c_rubies_log','c_rating_log')"));
        $row=self::db()->query('SELECT money,rubies,rating FROM kolhoz_collective WHERE id = 1')->fetch_assoc();
        $this->assertSame([101,202,303], array_map('intval', array_values($row)));
    }

    public function testInvalidAndFailedAuditRollback(): void
    {
        $before=$this->dbValue('SELECT money FROM kolhoz_collective WHERE id = 1');
        $this->post('?admin=collectives&edit=1', ['ok' => '1', 'money' => '777', 'level' => 'bad'], false);
        $this->assertSame($before, $this->dbValue('SELECT money FROM kolhoz_collective WHERE id = 1'));
        $this->assertTrue(self::db()->query('ALTER TABLE admin_mod_log RENAME COLUMN two_value TO test_hidden_value'));
        try {
            $this->post('?admin=collectives&edit=1', ['ok' => '1', 'money' => '777'], false);
            $this->assertSame($before, $this->dbValue('SELECT money FROM kolhoz_collective WHERE id = 1'));
        } finally {
            self::db()->query('ALTER TABLE admin_mod_log RENAME COLUMN test_hidden_value TO two_value');
        }
    }

    public function testCsrfAndNonAdminAreRejected(): void
    {
        $before=$this->dbValue('SELECT money FROM kolhoz_collective WHERE id = 1');
        $this->assertSame(403, $this->postRaw('?admin=collectives&edit=1', ['ok' => '1', 'money' => '1'], false)['code']);
        $this->newSession();
        $this->loginAs('t_mid');
        $this->assertSame(403, $this->post('?admin=collectives&edit=1', ['ok' => '1', 'money' => '1'], false)['code']);
        $this->assertSame($before, $this->dbValue('SELECT money FROM kolhoz_collective WHERE id = 1'));
    }
}
