<?php

final class PondMissingFishTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>99, 'sv'=>0, 'harvester_f'=>1, 'soiler_f'=>1, 'irregate_f'=>1,
            'gardener'=>0, 'trofim'=>0, 'trofim_time'=>0, 'workman'=>0, 'last_plant_f'=>999999, 'last_soil_f'=>999999]);
        $this->loginAs('t_mid');
        $this->get('?f_myfarm', false);
    }

    public function testMissingFishIsOccupiedAndExcludedFromActions(): void
    {
        $id=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_ground_f WHERE id_user=3');
        $fish=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_fish');
        foreach ([[0, '0', 'harvest_all'], [time()+3600, '0', 'soil_all'], [time()+3600, '1', 'water_all']] as [$readyAt, $soil, $expectedAction]) {
            $this->dbExec('UPDATE kolhoz_ground_f SET id_plant=?, time=?, time_soil=0, time_water=0, soil=? WHERE id=?', [$fish, $readyAt, $soil, $id]);
            self::assertStringContainsString('?f_myfarm&'.$expectedAction, $this->get('?f_myfarm', false)['body']);
            $this->dbExec('UPDATE kolhoz_ground_f SET id_plant=999999, time=?, time_soil=0, time_water=0, soil=? WHERE id=?', [$readyAt, $soil, $id]);
            $before=self::db()->query("SELECT * FROM kolhoz_ground_f WHERE id=$id")->fetch_assoc();
            $response=$this->get('?f_myfarm', false);
            self::assertSame(200, $response['code']);
            self::assertStringContainsString('Неизвестная рыба', $response['body']);
            foreach (['seat','harvest','soil','water','cultivator'] as $action) {
                self::assertStringNotContainsString('?f_myfarm&'.$action.'='.$id, $response['body']);
            }
            foreach (['harvest_all','soil_all','water_all'] as $action) {
                self::assertStringNotContainsString('?f_myfarm&'.$action, $response['body']);
            }
            self::assertSame($before, self::db()->query("SELECT * FROM kolhoz_ground_f WHERE id=$id")->fetch_assoc());
        }
    }

    public function testEmptyCatalogAndKnownFish(): void
    {
        $id=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_ground_f WHERE id_user=3');
        $fish=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_fish');
        self::assertGreaterThan(0, $fish);
        $this->dbExec('UPDATE kolhoz_ground_f SET id_plant=?, time=0 WHERE id=?', [$fish, $id]);
        $response=$this->get('?f_myfarm', false);
        self::assertStringContainsString('?f_myfarm&harvest='.$id, $response['body']);
        self::assertStringContainsString('?f_myfarm&harvest_all', $response['body']);
        $before=self::db()->query("SELECT * FROM kolhoz_ground_f WHERE id=$id")->fetch_assoc();
        $this->dbExec('DELETE FROM kolhoz_fish');
        // Изменение справочника в фикстуре сбрасывает общий кэш тестового веба.
        self::invalidateCatalogFixture(self::db());
        $response=$this->get('?f_myfarm', false);
        self::assertStringContainsString('Неизвестная рыба', $response['body']);
        self::assertStringNotContainsString('?f_myfarm&harvest_all', $response['body']);
        self::assertSame($before, self::db()->query("SELECT * FROM kolhoz_ground_f WHERE id=$id")->fetch_assoc());
    }
}
