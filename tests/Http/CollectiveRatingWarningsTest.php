<?php

final class CollectiveRatingWarningsTest extends HttpTestCase
{
    public function testRatingKeepsDeletedMemberAndScore(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->dbExec('INSERT INTO kolhoz_collective_user (id_collective, id_user, rating) VALUES (1, 999999, 4242)');
        $response = $this->get('?collective=1&selsovet&rating', false);
        $this->assertSame(200, $response['code']);
        $this->assertStringContainsString('Удалённый игрок', $response['body']);
        $this->assertStringNotContainsString('?user=999999', $response['body']);
        $this->assertStringContainsString('4.24k', $response['body']);
    }
}
