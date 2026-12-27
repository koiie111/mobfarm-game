<?php

final class GiftCounterSchemaTest extends HttpTestCase
{
    public function testGiftWriterUpdatesNumericCounters(): void
    {
        $this->setUser('t_mid', ['pod' => '0', 'podarok' => '0', 'timepodarok' => (string)(time() + 3600)]);
        $this->loginAs('t_mid');
        $once = $this->renderedActionToken('?podarok=view');
        $response = $this->post('?podarok&take', ['once' => $once]);
        self::assertSame(200, $response['code']);
        $user = $this->user('t_mid');
        self::assertSame('1', (string)$user['pod']);
        self::assertGreaterThan(time(), (int)$user['podarok']);
        self::assertGreaterThan((int)$user['podarok'], (int)$user['timepodarok']);
    }
}
