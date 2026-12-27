<?php

// Админское удаление на чужой странице требует оба признака и совпадение владельца.
final class ProfileObjectIdorTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
    }

    public function testStatusAloneCannotDeleteAndAdminCannotDeleteAnotherProfilesObject(): void
    {
        $this->dbExec('INSERT INTO kolhoz_mest (id, id_user) VALUES (99, 2), (100, 4)');
        $routes = [
            ['uf', 'kolhoz_ground', 1],
            ['uc', 'kolhoz_polka2', 1],
            ['upf', 'kolhoz_petground', 1],
            ['uo', 'kolhoz_pond', 1],
            ['uw', 'kolhoz_mest', 99],
        ];
        $this->setUser('t_mid', ['status' => 3, 'dostup' => 0]);
        $this->loginAs('t_mid');
        foreach ($routes as [$route, $table, $id]) {
            $owner = (int)$this->dbValue("SELECT id_user FROM `$table` WHERE id = ?", [$id]);
            $this->get("?$route=4&del=$id");
            $this->assertSame($owner, (int)$this->dbValue("SELECT id_user FROM `$table` WHERE id = ?", [$id]));
        }

        $this->setUser('t_mid', ['status' => 3, 'dostup' => 1]);
        $this->newSession();
        $this->loginAs('t_mid');
        foreach ($routes as [$route, $table, $id]) {
            $owner = (int)$this->dbValue("SELECT id_user FROM `$table` WHERE id = ?", [$id]);
            $this->get("?$route=4&del=$id&t=" . $this->csrfToken());
            $this->assertSame($owner, (int)$this->dbValue("SELECT id_user FROM `$table` WHERE id = ?", [$id]));
        }

        $this->get('?uf=4&del=5');
        $this->assertSame(4, (int)$this->dbValue('SELECT id_user FROM kolhoz_ground WHERE id = 5'));
        $this->get('?uf=4&del=5&t=' . $this->csrfToken());
        $this->assertNull($this->dbValue('SELECT id_user FROM kolhoz_ground WHERE id = 5'));
        $this->get('?uw=4&del=100&t=' . $this->csrfToken());
        $this->assertNull($this->dbValue('SELECT id_user FROM kolhoz_mest WHERE id = 100'));
    }
}
