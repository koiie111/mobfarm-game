<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

final class IconAtomicHttpTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>20, 'rating'=>0, 'iconka'=>2, 'rubies'=>5000, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        // CHECK не может ссылаться на AUTO_INCREMENT id; остальные строки тоже допустимы.
        self::db()->query('UPDATE kolhoz_user SET iconka=2');
        $this->loginAs('t_mid');
    }

    private function iconToken(bool $clean): string
    {
        $page=$this->get($clean ? '?shop=iconka' : '?shop=iconka&sell=1', false);
        self::assertSame(200, $page['code']);
        $prefix=$clean ? '&clean' : '&sell=1&ok';
        self::assertMatchesRegularExpression('~'.preg_quote($prefix, '~').'&t=[a-f0-9]{64}&once=([a-f0-9]{64})~', $page['body']);
        preg_match('~'.preg_quote($prefix, '~').'&t=[a-f0-9]{64}&once=([a-f0-9]{64})~', $page['body'], $match);
        return $match[1];
    }

    public static function actions(): array { return [['buy', 1000, 1], ['clean', 1, 0]]; }

    #[DataProvider('actions')]
    public function testReplayAndNewToken(string $action, int $price, int $icon): void
    {
        $clean=$action === 'clean';
        $token=$this->iconToken($clean);
        $path=$clean ? '?shop=iconka&clean' : '?shop=iconka&sell=1&ok';
        $request=$path.'&t='.$this->csrfToken().'&once='.$token;
        self::assertSame(403, $this->get($path.'&once='.$token, false)['code']);
        self::assertSame(200, $this->get($request, false)['code']);
        self::assertSame(5000-$price, (int)$this->user('t_mid')['rubies']);
        self::assertSame($icon, (int)$this->user('t_mid')['iconka']);
        self::assertSame(409, $this->get($request, false)['code']);
        self::assertSame(5000-$price, (int)$this->user('t_mid')['rubies']);
        if (!$clean) {
            $newToken=$this->iconToken(false);
            $this->get($path.'&t='.$this->csrfToken().'&once='.$newToken, false);
            self::assertSame(3000, (int)$this->user('t_mid')['rubies']);
        }
    }

    public function testChangedLevelScopeAndInsufficientFundsDoNotCharge(): void
    {
        $token=$this->iconToken(false);
        $csrf='&t='.$this->csrfToken().'&once='.$token;
        self::assertSame(409, $this->get('?shop=iconka&sell=2&ok'.$csrf, false)['code']);
        self::assertSame(5000, (int)$this->user('t_mid')['rubies']);
        $this->setUser('t_mid', ['level'=>14]);
        $lowLevel=$this->get('?shop=iconka&sell=1&ok'.$csrf, false);
        self::assertStringContainsString('Покупать можно с 15 уровня', $lowLevel['body']);
        self::assertSame(5000, (int)$this->user('t_mid')['rubies']);
        $this->setUser('t_mid', ['level'=>20, 'rubies'=>999]);
        $this->get('?shop=iconka&sell=1&ok'.$csrf, false);
        self::assertSame(999, (int)$this->user('t_mid')['rubies']);
        self::assertSame(2, (int)$this->user('t_mid')['iconka']);
        $this->setUser('t_mid', ['rubies'=>1000]);
        $this->get('?shop=iconka&sell=1&ok'.$csrf, false);
        self::assertSame(0, (int)$this->user('t_mid')['rubies']);
        self::assertSame(1, (int)$this->user('t_mid')['iconka']);
    }

    public function testCombinedActionsAndInvalidSelectorDoNotCharge(): void
    {
        $token=$this->iconToken(false);
        $path='?shop=iconka&sell=1&ok&t='.$this->csrfToken().'&once='.$token;
        foreach ([$path.'&clean', str_replace('sell=1', 'sell[]=1', $path)] as $invalid) {
            self::assertSame(400, $this->get($invalid, false)['code']);
            self::assertSame(5000, (int)$this->user('t_mid')['rubies']);
            self::assertSame(2, (int)$this->user('t_mid')['iconka']);
        }
        self::assertSame(200, $this->get($path)['code']);
        self::assertSame(4000, (int)$this->user('t_mid')['rubies']);
    }

    #[DataProvider('actions')]
    public function testSqlFailureRollsBackPaymentAndToken(string $action, int $price, int $icon): void
    {
        $clean=$action === 'clean';
        $token=$this->iconToken($clean);
        $path=$clean ? '?shop=iconka&clean' : '?shop=iconka&sell=1&ok';
        $request=$path.'&t='.$this->csrfToken().'&once='.$token;
        self::assertTrue(self::db()->query('ALTER TABLE kolhoz_user ADD CONSTRAINT reject_icon_change CHECK (iconka <> '.$icon.')'), self::db()->error);
        try {
            self::assertSame(500, $this->get($request, false)['code']);
            self::assertSame(5000, (int)$this->user('t_mid')['rubies']);
            self::assertSame(2, (int)$this->user('t_mid')['iconka']);
            self::assertSame(0, (int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)", [hash('sha256', $token)]));
        } finally {
            self::db()->query('ALTER TABLE kolhoz_user DROP CHECK reject_icon_change');
        }
        self::assertSame(200, $this->get($request, false)['code']);
        self::assertSame(5000-$price, (int)$this->user('t_mid')['rubies']);
        self::assertSame($icon, (int)$this->user('t_mid')['iconka']);
    }
}
