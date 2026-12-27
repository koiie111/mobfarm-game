<?php

final class HuntLocationWarningsTest extends HttpTestCase
{
    public function testMissingOrArrayActionShowsLocationsWithoutChangingSelection(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->dbExec("INSERT INTO oxota (ids, lok, time_s, date_r) VALUES (3, '2', 0, 0)");
        foreach (['?ohota_lock', '?ohota_lock&action[]=x'] as $route) {
            $response = $this->get($route, false);
            $this->assertSame(200, $response['code']);
            $this->assertStringContainsString('?ohota_lock&action=lok0', $response['body']);
            $this->assertSame('2', (string)$this->dbValue('SELECT lok FROM oxota WHERE ids = 3'));
        }
    }
}
