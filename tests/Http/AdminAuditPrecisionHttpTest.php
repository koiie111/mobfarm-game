<?php

require_once __DIR__ . '/../../inc/lib/admin_audit.php';

final class AdminAuditPrecisionHttpTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_admin');
        $this->extraHeaders = ['Referer: ' . TEST_BASE . '/?admin'];
    }

    public function testEditorsPreserveLargeInputAndRejectFractions(): void
    {
        $amount='9223372036854775808';
        $this->post('?admin=users&edit=2', ['ok' => '1', 'money' => $amount], false);
        $this->assertSame($amount, admin_decimal_normalize((string)$this->user('t_novice')['money']));
        $this->post('?admin_mod=2', ['money_submit' => 'OK', 'money_number' => '1.5'], false);
        $this->assertSame($amount, admin_decimal_normalize((string)$this->user('t_novice')['money']));
        $this->post('?admin_mod=2', ['money_submit' => 'OK', 'money_number' => '9223372036854775818'], false);
        $this->assertSame('9223372036854775818', admin_decimal_normalize((string)$this->user('t_novice')['money']));
    }

    public function testGiftAddsToLargeBalanceExactlyAndRejectsFraction(): void
    {
        self::db()->query("UPDATE kolhoz_user SET money = '9223372036854775808' WHERE id = 2");
        $this->post('?admin=podarok&mon_user=ok', ['money' => '1.5'], false);
        $this->assertSame('9223372036854775808', admin_decimal_normalize((string)$this->user('t_novice')['money']));
        $this->post('?admin=podarok&mon_user=ok', ['money' => '10'], false);
        $this->assertSame('9223372036854775818', admin_decimal_normalize((string)$this->user('t_novice')['money']));
    }

    public function testAdminFormShowsExactAmountAndUnchangedSubmitDoesNotAlterBalance(): void
    {
        $amount='9007199254740993';
        $this->setUser('t_novice', ['money'=>$amount, 'rubies'=>'1234567890123456.25', 'rating'=>'1234567890123456.5']);
        $before=(int)$this->dbValue('SELECT COUNT(*) FROM admin_mod_log WHERE id_komu=2');
        $page=$this->get('?admin_mod=2', false);
        self::assertStringContainsString('name="money_number" value="'.$amount.'"', $page['body']);
        self::assertStringContainsString('name="rubies_number" value="1234567890123456.25"', $page['body']);
        self::assertStringContainsString('name="rating_number" value="1234567890123456.5"', $page['body']);
        $this->post('?admin_mod=2', ['money_submit'=>'OK', 'money_number'=>$amount], false);
        $this->post('?admin_mod=2', ['rubies_submit'=>'OK', 'rubies_number'=>'1234567890123456.25'], false);
        $this->post('?admin_mod=2', ['rating_submit'=>'OK', 'rating_number'=>'1234567890123456.5'], false);
        $user=$this->user('t_novice');
        self::assertSame($amount,admin_decimal_normalize((string)$user['money']));
        self::assertSame('1234567890123456.25',admin_decimal_normalize((string)$user['rubies']));
        self::assertSame('1234567890123456.5',admin_decimal_normalize((string)$user['rating']));
        self::assertSame($before,(int)$this->dbValue('SELECT COUNT(*) FROM admin_mod_log WHERE id_komu=2'));
    }
}
