<?php

final class CollectiveHistoryWarningsTest extends HttpTestCase
{
    public function testHistoryKeepsDeletedUsersAndUsesViewedCollectiveName(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->dbExec("INSERT INTO kolhoz_collective (name) VALUES ('Другой колхоз')");
        $id = (int)self::db()->insert_id;
        $this->dbExec("INSERT INTO kolhoz_collective_history (id_collective, id_user, id_who, time, type, dei) VALUES (?, 999998, 999999, 1, 'in', 'who')", [$id]);
        $response = $this->get('?collective=' . $id . '&selsovet&history', false);
        $this->assertSame(200, $response['code']);
        $this->assertStringContainsString("?collective=$id'>Другой колхоз</a> / История", $response['body']);
        $this->assertSame(2, substr_count($response['body'], 'Удалённый игрок'));
        $this->assertStringNotContainsString('?user=999998', $response['body']);
    }
}
