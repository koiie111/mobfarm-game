<?php

final class ResourceDisplayPrecisionHttpTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_mid');
    }

    public function testFooterShowsExactLargeFractionalBalances(): void
    {
        $this->setUser('t_mid', ['money'=>'9007199254740993.125', 'rubies'=>'0.5']);
        $response=$this->get('?myfarm', false);
        self::assertSame(200,$response['code']);
        self::assertStringContainsString("9'007'199'254'740'993.125",$response['body']);
        self::assertStringContainsString('>0.5</span>',$response['body']);
        $user=$this->user('t_mid');
        self::assertSame('9007199254740993.125',rtrim(rtrim((string)$user['money'], '0'), '.'));
        self::assertSame('0.5',rtrim(rtrim((string)$user['rubies'], '0'), '.'));
    }
}
