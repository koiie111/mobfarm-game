<?php

final class FeatureSchemaIntegrationTest extends HttpTestCase
{
    public function testRestoredSectionsCoexistWithoutInventingRewards(): void
    {
        $log = getenv('PHP_TEST_ERROR_LOG');
        if ($log !== false) {
            self::assertFileExists($log);
            clearstatcache(true, $log);
            $offset = filesize($log);
        }
        $this->setUser('t_rich', ['paseka_time' => '2000000000', 'med' => '10']);
        $this->loginAs('t_rich');
        $before = $this->user('t_rich');
        self::assertStringContainsString('Нет доступных ресурсов для добычи', $this->get('?mymine&new_mine&ok&t=' . $this->csrfToken())['body']);
        self::assertStringContainsString('Для продажи ничего нет', $this->get('?storage')['body']);
        self::assertSame(400, $this->get('?quest&gotovo&t=' . $this->csrfToken(), false)['code']);
        self::assertStringContainsString('Список пуст', $this->get('?quest')['body']);
        self::assertSame(200, $this->get('?arena')['code']);
        self::assertStringContainsString('Продажа мёда пока недоступна', $this->get('?paseka&processing=1&t=' . $this->csrfToken())['body']);
        $after = $this->user('t_rich');
        foreach (['money','rubies','euro','zkl','med'] as $field) self::assertSame($before[$field], $after[$field], $field);
        if ($log !== false) {
            $tail = file_get_contents($log, false, null, $offset);
            self::assertIsString($tail);
            self::assertDoesNotMatchRegularExpression('~"kind"\s*:\s*"php_error"|(?:Warning|Notice|Deprecated):~', $tail);
        }
    }
}
