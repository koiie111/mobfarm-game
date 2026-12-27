<?php

final class StartWarningsTest extends HttpTestCase
{
    public function testMissingCollectiveDoesNotCreatePhantomMembership(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->dbExec('UPDATE kolhoz_collective_user SET id_collective = 999999 WHERE id_user = 3');
        $response = $this->get('?settings', false);
        $this->assertSame(200, $response['code']);
        $this->assertStringContainsString('Настройки', $response['body']);
        $this->assertStringNotContainsString('?mycollective', $response['body']);
        $this->assertSame('999999', (string)$this->dbValue('SELECT id_collective FROM kolhoz_collective_user WHERE id_user = 3'));
    }
}
