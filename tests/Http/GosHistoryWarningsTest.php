<?php

final class GosHistoryWarningsTest extends HttpTestCase
{
    public function testDeletedReferencesDoNotHideOrdersOrResults(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->dbExec("INSERT INTO kolhoz_collective_gos (id_plant, active, time, type) VALUES (999999, '0', 1, 'rating')");
        $id = (int)self::db()->insert_id;
        $this->dbExec('INSERT INTO kolhoz_collective_gos_ct (id_gos, id_collective, count) VALUES (?, 999999, 17)', [$id]);
        $history = $this->get('?goshistory', false);
        $this->assertSame(200, $history['code']);
        $this->assertStringContainsString('Неизвестное растение', $history['body']);
        $this->assertStringContainsString('?gos=' . $id, $history['body']);
        $results = $this->get('?gos=' . $id, false);
        $this->assertSame(200, $results['code']);
        $this->assertStringContainsString('Удалённый колхоз', $results['body']);
        $this->assertStringContainsString('17', $results['body']);
    }
}
