<?php

final class LegacyArenaFallbackTest extends HttpTestCase
{
    public function testUnavailableLegacyArenaDoesNotChangeResources(): void
    {
        $this->loginAs('t_novice');
        $before = $this->user('t_novice');
        $page = $this->get('?arena&abilities');
        self::assertSame(200, $page['code']);
        self::assertStringContainsString('Арена пока недоступна', $page['body']);
        $after = $this->user('t_novice');
        foreach (['money','rubies','euro','zkl'] as $field) self::assertSame($before[$field], $after[$field], $field);
    }

    public function testMainArenaRemainsAvailable(): void
    {
        $this->loginAs('t_mid');
        $page = $this->get('?arena');
        self::assertSame(200, $page['code']);
        self::assertStringNotContainsString('Арена пока недоступна', $page['body']);
    }
}
