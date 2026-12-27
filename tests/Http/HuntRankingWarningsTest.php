<?php

final class HuntRankingWarningsTest extends HttpTestCase
{
    public function testMissingPlayerKeepsHuntResult(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->dbExec('INSERT INTO oxota (ids, zvereu_ubito, time_s, date_r) VALUES (999999, 47, 0, 0)');
        $response = $this->get('?ohota_top', false);
        $this->assertSame(200, $response['code']);
        $this->assertStringContainsString('Удалённый игрок', $response['body']);
        $this->assertStringContainsString('47', $response['body']);
        $this->assertStringNotContainsString('?user=999999', $response['body']);
    }
}
