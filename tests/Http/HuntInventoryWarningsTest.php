<?php

final class HuntInventoryWarningsTest extends HttpTestCase
{
    public function testInventoryWithoutHuntRecordOffersStartWithoutCreatingOne(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->dbExec('DELETE FROM oxota WHERE ids = 3');
        $response = $this->get('?ohota_xran', false);
        $this->assertSame(200, $response['code']);
        $this->assertStringContainsString('Сначала начните охоту', $response['body']);
        $this->assertStringContainsString('?ohota_index', $response['body']);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM oxota WHERE ids = 3'));
    }
}
