<?php

final class LayoutTest extends HttpTestCase
{
    public function testLegacyTestPageDoesNotEmbedMissingFlashFile(): void
    {
        $this->loginAs('t_mid');
        $page = $this->get('?test');
        self::assertSame(200, $page['code']);
        self::assertStringNotContainsString('.swf', $page['body']);
        self::assertStringNotContainsString('application/x-shockwave-flash', $page['body']);
        self::assertSame(1, substr_count($page['body'], 'Вы вошли как'));
    }

    public function testDispatcherFinishesEachPageOnce(): void
    {
        $this->loginAs('t_mid');
        foreach (['friends', 'blacklist', 'settings', 'anketa', 'support', 'smiles', 'myfarm'] as $route) {
            $page = $this->get('?'.$route);
            self::assertSame(200, $page['code'], $route);
            self::assertStringStartsWith('<!DOCTYPE html>', ltrim($page['body']), $route);
            self::assertSame(1, substr_count($page['body'], '<!DOCTYPE html>'), $route);
            self::assertStringNotContainsString('<?xml', $page['body'], $route);
            self::assertStringContainsString('<meta charset="utf-8">', $page['body'], $route);
            self::assertStringContainsString('<meta name="viewport" content="width=device-width, initial-scale=1">', $page['body'], $route);
            self::assertSame(1, substr_count($page['body'], 'Вы вошли как'), $route);
            if ($route !== 'myfarm') self::assertStringNotContainsString('<h1>Грядки</h1>', $page['body'], $route);
        }
    }
}
