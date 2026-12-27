<?php
declare(strict_types=1);

final class NoCollectiveFarmWarningsTest extends HttpTestCase
{
    public function testPeriodicFooterWithoutCollectiveKeepsPagesAvailable(): void
    {
        self::resetDb();
        $this->setUser('t_novice', ['rating'=>0, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_novice');
        for ($request=0; $request<26; $request++) {
            self::assertSame(200, $this->get('?myfarm', false)['code'], 'Просмотр '.$request);
        }
    }

    public function testIncomeAndFarmWithoutMembershipDoNotShowHelicopterOrWarn(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user = 3');
        $this->dbExec('UPDATE kolhoz_user SET umoney = 125 WHERE id = 3');
        $log = getenv('PHP_TEST_ERROR_LOG');
        $offset = 0;
        if ($log !== false) {
            self::assertFileExists($log);
            clearstatcache(true, $log);
            $offset = filesize($log);
        }
        $response = $this->get('?myfarm', false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString('125 мон.', $response['body']);
        self::assertStringNotContainsString('Вызвать вертолёт', $response['body']);
        self::assertStringNotContainsString('колхозный налог', $response['body']);
        self::assertSame('0', (string)$this->dbValue('SELECT umoney FROM kolhoz_user WHERE id = 3'));
        if ($log !== false) {
            $tail = file_get_contents($log, false, null, $offset);
            self::assertIsString($tail);
            self::assertDoesNotMatchRegularExpression('~"kind"\s*:\s*"php_error"|(?:Warning|Notice|Deprecated):~', $tail);
        }
    }

    public function testRemovingMembershipBetweenRequestsRemovesOnlyItsLink(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user = 3');
        $this->dbExec('INSERT INTO kolhoz_collective_user (id_collective,id_user,status) VALUES (1,3,7)');
        $before = $this->get('?myfarm', false);
        self::assertSame(200, $before['code']);
        self::assertStringContainsString('?collective=1&hangar', $before['body']);
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user = 3');
        $after = $this->get('?myfarm', false);
        self::assertSame(200, $after['code']);
        self::assertStringNotContainsString('Вызвать вертолёт', $after['body']);
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_user WHERE id_user = 3'));
    }
}
