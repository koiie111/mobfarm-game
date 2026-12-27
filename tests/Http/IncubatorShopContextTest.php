<?php
declare(strict_types=1);

final class IncubatorShopContextTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['rubies'=>100, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_mid');
    }

    public function testMissingSchemaIsUnavailableAndRejectsMissingCsrf(): void
    {
        $log=getenv('PHP_TEST_ERROR_LOG');
        if ($log === false) self::markTestSkipped('PHP_TEST_ERROR_LOG не задан');
        self::assertFileExists($log);
        clearstatcache(true, $log);
        $offset=filesize($log);
        $page=$this->get('?shop=incubator', false);
        self::assertSame(404, $page['code']);
        self::assertStringContainsString('Раздел недоступен', $page['body']);
        self::assertSame(403, $this->get('?shop=incubator&level&ok', false)['code']);
        self::assertSame(404, $this->get('?shop=incubator&level&ok&t='.$this->csrfToken(), false)['code']);
        self::assertSame('100', (string)$this->user('t_mid')['rubies']);
        $tail=file_get_contents($log, false, null, $offset);
        self::assertIsString($tail);
        self::assertDoesNotMatchRegularExpression('~"kind"\s*:\s*"php_error"|(?:Warning|Notice|Deprecated):~', $tail);
    }

    public function testAvailableColumnShowsTheActualUpgradePrice(): void
    {
        self::db()->query('ALTER TABLE kolhoz_user ADD COLUMN incubator INT NOT NULL DEFAULT 0');
        try {
            foreach ([0=>50, 1=>1] as $level=>$price) {
                $this->dbExec('UPDATE kolhoz_user SET incubator='.$level.' WHERE id=3');
                $page=$this->get('?shop=incubator', false);
                self::assertSame(200, $page['code']);
                self::assertStringContainsString("<span class='title'>$price</span>", $page['body']);
            }
        } finally {
            self::db()->query('ALTER TABLE kolhoz_user DROP COLUMN incubator');
        }
    }
}
