<?php

final class CollectiveWarningsTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
    }

    public function testAnnouncementSurvivesMissingAuthorOnBothViews(): void
    {
        $this->dbExec("UPDATE kolhoz_collective SET titleText = 'Объявление', titleText_user = 999999 WHERE id = 1");
        foreach (['?mycollective', '?collective=1'] as $path) {
            $response = $this->get($path, false);
            $this->assertSame(200, $response['code']);
            $this->assertStringContainsString('Удалённый игрок', $response['body']);
            $this->assertStringContainsString('Объявление', $response['body']);
            $this->assertStringNotContainsString('?user=999999', $response['body']);
        }
    }

    public function testOwnCollectiveWithoutMembershipIsUnavailableWithoutWarnings(): void
    {
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user = 3');
        $log=getenv('PHP_TEST_ERROR_LOG');
        if ($log === false) self::markTestSkipped('PHP_TEST_ERROR_LOG не задан');
        self::assertFileExists($log);
        clearstatcache(true, $log);
        $offset=filesize($log);
        $response=$this->get('?mycollective', false);
        self::assertSame(404, $response['code']);
        self::assertStringContainsString('Колхоз недоступен', $response['body']);
        $tail=file_get_contents($log, false, null, $offset);
        self::assertIsString($tail);
        self::assertDoesNotMatchRegularExpression('~"kind"\s*:\s*"php_error"|(?:Warning|Notice|Deprecated):~', $tail);
    }

    public function testVisitorCanViewCollectiveWithoutMembership(): void
    {
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user = 3');
        $response = $this->get('?collective=1', false);
        $this->assertSame(200, $response['code']);
        $this->assertStringContainsString('Налоговая', $response['body']);
        $this->assertStringNotContainsString('?collective=1&nalog', $response['body']);
    }
}
