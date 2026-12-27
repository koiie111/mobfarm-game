<?php

final class RegistrationLimitsTest extends HttpTestCase
{
    protected function setUp(): void { self::resetDb(); }

    public function testMaximumLengthRegistrationAndEmptyInvitation(): void
    {
        $nick = str_repeat('ё', 16);
        $email = str_repeat('a', 42) . '@ab.test';
        $page = $this->get('?reG')['body'];
        self::assertMatchesRegularExpression('/name="nick"[^>]*maxlength="16"/', $page);
        self::assertMatchesRegularExpression('/name="email"[^>]*maxlength="50"/', $page);
        $this->post('?reG', ['nick'=>$nick, 'password'=>'test123', 'password2'=>'test123', 'email'=>$email, 'pol'=>'1', 'id'=>'']);
        $row = self::db()->execute_query('SELECT nick,email,money,rubies,id_prig FROM kolhoz_user WHERE nick=?', [$nick])->fetch_assoc();
        self::assertNotNull($row);
        self::assertSame($nick, $row['nick']);
        self::assertSame($email, $row['email']);
        self::assertSame('500000.000000', (string)$row['money']);
        self::assertSame('5000.000000', (string)$row['rubies']);
        self::assertSame('0', (string)$row['id_prig']);
    }

    public function testRegistrationWithoutInvitation(): void
    {
        $nick = 'ТестРегистрации';
        $this->get('?reG');
        $this->post('?reG', ['nick'=>$nick, 'password'=>'test123', 'password2'=>'test123', 'email'=>'register@ab.test', 'pol'=>'1']);
        self::assertSame('0', (string)$this->dbValue('SELECT id_prig FROM kolhoz_user WHERE nick=?', [$nick]));
    }

    public function testOverlongNickAndEmailAreRejectedWithoutInsertion(): void
    {
        $this->get('?reG');
        $before = (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_user');
        $data = ['nick'=>str_repeat('ё', 17), 'password'=>'test123', 'password2'=>'test123', 'email'=>'valid@ab.test', 'pol'=>'1'];
        $response = $this->post('?reG', $data);
        self::assertStringContainsString('Длина ника превышает 16 символов', $response['body']);
        self::assertSame($before, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_user'));
        $data['nick'] = 'ТестПредельный';
        $data['email'] = str_repeat('a', 43) . '@ab.test';
        $response = $this->post('?reG', $data);
        self::assertStringContainsString('Длина Email превышает 50 символов', $response['body']);
        self::assertSame($before, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_user'));
    }
}
