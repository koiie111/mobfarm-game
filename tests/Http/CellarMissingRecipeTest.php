<?php

final class CellarMissingRecipeTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>99, 'sv'=>0, 'harvester2'=>1, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_mid');
    }

    public function testUnknownRecipeRemainsOccupiedAndHasNoActions(): void
    {
        $this->dbExec('UPDATE kolhoz_polka2 SET id_plant2=999999, cultivator2=1, time=0 WHERE id=1 AND id_user=3');
        $before=self::db()->query('SELECT * FROM kolhoz_polka2 WHERE id=1')->fetch_assoc();
        $response=$this->get('?mycellar', false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString('Неизвестная заготовка', $response['body']);
        self::assertStringNotContainsString('?mycellar&seat2=1', $response['body']);
        self::assertStringNotContainsString('?mycellar&harvest2=1', $response['body']);
        self::assertStringNotContainsString('?mycellar&harvest_all2', $response['body']);
        self::assertSame($before, self::db()->query('SELECT * FROM kolhoz_polka2 WHERE id=1')->fetch_assoc());
    }

    public function testPlayerWithoutCollectiveDoesNotGetHangarLink(): void
    {
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user=3');
        $response=$this->get('?mycellar', false);
        self::assertSame(200, $response['code']);
        self::assertStringNotContainsString('&hangar', $response['body']);
    }
}
