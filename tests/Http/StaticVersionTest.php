<?php

final class StaticVersionTest extends HttpTestCase
{
    public function testStylesheetUsesItsContentVersion(): void
    {
        $version = substr(hash_file('sha256', dirname(__DIR__, 2).'/public/main.css'), 0, 12);
        self::assertStringContainsString('href="main.css?v='.$version.'"', $this->get('?auth')['body']);
    }

    public function testMaintenanceIsTemporaryForRegularPlayers(): void
    {
        $this->loginAs('t_novice');
        $this->dbExec('UPDATE adminka SET teh=? WHERE id=1', ['1']);
        try {
            $response = $this->get('?forum', false);
            self::assertSame(503, $response['code']);
            self::assertStringContainsString('Retry-After: 300', $response['headers']);
            self::assertSame(1, substr_count(strtolower($response['body']), '<!doctype html>'));
            self::assertStringContainsString('Сервер игры временно недоступен.', $response['body']);
        } finally {
            $this->dbExec('UPDATE adminka SET teh=? WHERE id=1', ['0']);
        }
    }
}
