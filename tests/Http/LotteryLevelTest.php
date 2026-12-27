<?php

final class LotteryLevelTest extends HttpTestCase
{
    public function testLevel35CanPurchaseWithValidCsrf(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level' => 35, 'rating' => 0, 'money' => 100000000,
            'gardener' => 0, 'garden_time' => 0, 'trofim' => 0, 'workman' => 0]);
        $this->loginAs('t_mid');
        $before = $this->user('t_mid');
        $page=$this->get('?lottery',false)['body'];
        preg_match("~href=['\"](\?lottery&start=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$link);
        self::assertNotEmpty($link);
        $response = $this->get($link[1], false);
        self::assertSame(200, $response['code']);
        self::assertSame((int)$before['money'] - 20000000, (int)$this->user('t_mid')['money']);
        self::assertStringContainsString('Ваш выигрыш', $response['body']);
    }

    public function testLevel34CannotPurchaseWithValidCsrf(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level' => 34, 'rating' => 0, 'money' => 100000000, 'gardener' => 0, 'garden_time' => 0]);
        $this->loginAs('t_mid');
        $before = $this->user('t_mid');
        self::assertSame(34, (int)$before['level']);
        $response = $this->get('?lottery&start=1&t=' . $this->csrfToken(), false);
        $after = $this->user('t_mid');
        self::assertSame(200, $response['code']);
        self::assertSame($before['money'], $after['money']);
        self::assertSame($before['rubies'], $after['rubies']);
        self::assertSame($before['rating'], $after['rating']);
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_lottery'));
        self::assertStringNotContainsString('Ваш выигрыш', $response['body']);
    }
}
