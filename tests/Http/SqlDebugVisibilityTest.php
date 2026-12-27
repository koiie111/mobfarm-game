<?php

final class SqlDebugVisibilityTest extends HttpTestCase
{
    public function testDebugSummaryRequiresBothConfigurationAndAdministrator(): void
    {
        $this->loginAs('t_mid');
        foreach ([[0,0], [3,0], [3,1]] as [$status, $access]) {
            $this->setUser('t_mid', ['status'=>$status, 'dostup'=>$access]);
            $page = $this->get('?forum')['body'];
            $visible = getenv('DEBUG_SQL') === '1' && $status === 3 && $access === 1;
            self::assertSame($visible, str_contains($page, '<summary>SQL:'));
            if ($visible) {
                self::assertMatchesRegularExpression('~<summary>SQL: [1-9][0-9]* запросов, [0-9.]+ мс</summary>~u', $page);
                self::assertStringNotContainsString('kolhoz_user', $page);
            }
        }
    }
}
