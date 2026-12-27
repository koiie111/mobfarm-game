<?php

final class ProfileWarningsTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_novice');
    }

    public function testProfilesWithoutMembershipAndWithMissingSpouse(): void
    {
        $this->setUser('t_mid', ['brak' => 'нет такого игрока']);
        $this->assertSame(200, $this->get('?user=2')['code']);
        $response = $this->get('?user=3');
        $this->assertSame(200, $response['code']);
        $this->assertStringContainsString('t_mid', $response['body']);
        $this->assertStringContainsString('Удалённый игрок', $response['body']);
        $this->assertSame(200, $this->get('?communication=3')['code']);
        $this->assertSame(200, $this->get('?blacklist')['code']);
    }

    public function testProfileNavigationDoesNotChangeMembership(): void
    {
        $before = (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_user');
        $this->get('?user=3');
        $this->get('?user=3&status_ct');
        $this->assertSame($before, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_user'));
    }
    public function testCollectiveMemberProfileAndMissingModerator(): void
    {
        $this->newSession();
        $this->loginAs('t_mid');
        $this->dbExec("INSERT INTO kolhoz_ban (id_user,id_who,time,msg,izg) VALUES (2,999999,?,'Причина','0')", [time() + 3600]);
        $body = $this->get('?user=2')['body'];
        $this->assertStringContainsString('Удалённый модератор', $body);
        $this->assertSame(200, $this->get('?user=3')['code']);
        $this->assertSame(200, $this->get('?user=4')['code']);
        $this->assertSame(200, $this->get('?anketa')['code']);
    }

    public function testOtherFarmDistinguishesPlantedAndEmptyAndMissingAnimal(): void
    {
        self::db()->query('DELETE FROM kolhoz_ground WHERE id_user = 3');
        self::db()->query("INSERT INTO kolhoz_ground (id_user,id_plant) VALUES (3,5),(3,0)");
        $body = $this->get('?uf=3')['body'];
        $this->assertStringContainsString('Земля, готовая к посеву', $body);
        self::db()->query('DELETE FROM kolhoz_petground WHERE id_user = 3');
        self::db()->query('INSERT INTO kolhoz_petground (id_user,id_pet) VALUES (3,999999)');
        $this->assertStringContainsString('Неизвестное животное', $this->get('?upf=3')['body']);
    }

    public function testProfileSubpagesOpen(): void
    {
        foreach (['?user=3&history', '?user=3&farm', '?user=3&bonus', '?user=3&heli', '?user=3&texnika', '?user=3&workes', '?uf=3', '?uo=3', '?upf=3', '?uc=3', '?uw=3', '?AvatarUpload'] as $path) {
            $this->assertSame(200, $this->get($path, false)['code'], $path);
        }
    }

    public function testWorkerNameBelongsToViewedFarmer(): void
    {
        $this->setUser('t_mid', ['gardener' => 3, 'garden_time' => time() + 3600]);
        $body = $this->get('?user=3&workes')['body'];
        $this->assertStringContainsString('Садовник Ярило', $body);
    }

}
