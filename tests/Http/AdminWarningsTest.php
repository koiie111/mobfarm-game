<?php

final class AdminWarningsTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_admin');
    }

    public function testCleanerCountsOrphansAndLeavesValidRows(): void
    {
        self::db()->query('INSERT INTO kolhoz_ground (id_user) VALUES (999999)');
        $body = $this->get('?admin=cleaner&myfarm_inf')['body'];
        $this->assertStringContainsString('1</b> записей для удаления', $body);
        $valid = (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user = 2');
        $this->get('?admin=cleaner&myfarm_inf&del=all&t=' . $this->csrfToken());
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user = 999999'));
        $this->assertSame($valid, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user = 2'));
    }

    public function testAnnouncementNavigationAndMissingRecipientDoNotCreateEntry(): void
    {
        $before = (int)$this->dbValue('SELECT COUNT(*) FROM obyv');
        $this->get('?admin=obyv');
        $this->post('?admin=obyv&save', ['opis' => 'Тест']);
        $this->assertSame($before, (int)$this->dbValue('SELECT COUNT(*) FROM obyv'));
    }
    public function testAdminCatalogPagesOpenWithoutChanges(): void
    {
        foreach (['plants', 'recipes', 'pets', 'fish', 'soils', 'levels', 'gifts', 'smiles', 'users', 'iconupload', 'spam', 'spam_log', 'cleaner', 'gos', 'collectives', 'trees', 'obyv', 'podarok'] as $module) {
            $response = $this->get('?admin=' . $module, false);
            $this->assertSame(200, $response['code'], $module);
        }
    }

    public function testCatalogFormsOpenWithoutSubmitting(): void
    {
        foreach (['plants' => 5, 'recipes' => 277, 'pets' => 1, 'fish' => 1, 'soils' => 1, 'trees' => 1, 'levels' => 1, 'gos' => 1, 'users' => 2, 'collectives' => 1] as $module => $id) {
            $this->assertSame(200, $this->get('?admin=' . $module . '&edit=' . $id, false)['code'], $module);
            if ($module !== 'users') $this->assertSame($module === 'collectives' ? 404 : 200, $this->get('?admin=' . $module . '&add', false)['code'], $module);
        }
    }

    public function testEditFormsDoNotInventMissingColumns(): void
    {
        $money = (string)$this->user('t_novice')['money'];
        $body = $this->get('?admin=users&edit=2')['body'];
        $this->assertStringContainsString("name='money'", $body);
        $this->assertStringNotContainsString('name="labs"', $body);
        $this->assertStringNotContainsString('name="crystal"', $body);
        $this->assertSame($money, (string)$this->user('t_novice')['money']);
        $fish = $this->get('?admin=fish&edit=1')['body'];
        $this->assertStringNotContainsString('name="rost"', $fish);
        $this->assertStringNotContainsString('name="rost"', $this->get('?admin=fish&add')['body']);
    }

    public function testCatalogRejectsIncompleteNewItems(): void
    {
        $this->extraHeaders = ['Referer: ' . TEST_BASE . '/?admin'];
        foreach (['plants' => 'kolhoz_plant', 'recipes' => 'kolhoz_plant2', 'pets' => 'kolhoz_pet', 'fish' => 'kolhoz_fish', 'soils' => 'kolhoz_soil', 'trees' => 'kolhoz_tree', 'collectives' => 'kolhoz_user'] as $module => $table) {
            $before = (int)$this->dbValue("SELECT COUNT(*) FROM `$table`");
            $response = $this->post('?admin=' . $module . '&add', ['ok' => '1'], false);
            $this->assertSame($module === 'collectives' ? 404 : 200, $response['code'], $module);
            $this->assertStringContainsString($module === 'collectives' ? 'Раздел недоступен' : 'Заполните все обязательные поля', $response['body'], $module);
            $this->assertSame($before, (int)$this->dbValue("SELECT COUNT(*) FROM `$table`"), $module);
        }
    }

    public function testCatalogRejectsIncompleteEdits(): void
    {
        $this->extraHeaders = ['Referer: ' . TEST_BASE . '/?admin'];
        foreach (['plants' => ['kolhoz_plant', 5], 'recipes' => ['kolhoz_plant2', 277], 'pets' => ['kolhoz_pet', 1], 'fish' => ['kolhoz_fish', 1], 'soils' => ['kolhoz_soil', 1], 'trees' => ['kolhoz_tree', 1]] as $module => [$table, $id]) {
            $before = $this->dbValue("SELECT name FROM `$table` WHERE id = ?", [$id]);
            $response = $this->post('?admin=' . $module . '&edit=' . $id, ['ok' => '1'], false);
            $this->assertSame($module === 'collectives' ? 404 : 200, $response['code'], $module);
            $this->assertStringContainsString($module === 'collectives' ? 'Раздел недоступен' : 'Заполните все обязательные поля', $response['body'], $module);
            $this->assertSame($before, $this->dbValue("SELECT name FROM `$table` WHERE id = ?", [$id]), $module);
        }
    }

    public function testOtherAdminFormsRejectMissingFields(): void
    {
        $this->extraHeaders = ['Referer: ' . TEST_BASE . '/?admin'];
        $cases = [
            ['?admin=levels&add', 'kolhoz_level'], ['?admin=levels&edit=1', 'kolhoz_level'],
            ['?admin=gos&add', 'kolhoz_collective_gos'], ['?admin=gos&edit=1', 'kolhoz_collective_gos'],
            ['?admin=gifts&add', 'kolhoz_gift_cat'], ['?admin=gifts&edit=2', 'kolhoz_gift_cat'],
            ['?admin=gifts&cat=2&add', 'kolhoz_gift'], ['?admin=spam&add', 'spam'],
        ];
        foreach ($cases as [$path, $table]) {
            $before = (int)$this->dbValue("SELECT COUNT(*) FROM `$table`");
            $response = $this->post($path, ['ok' => '1'], false);
            $this->assertSame(200, $response['code'], $path);
            $this->assertStringContainsString('Заполните все обязательные поля', $response['body'], $path);
            $this->assertSame($before, (int)$this->dbValue("SELECT COUNT(*) FROM `$table`"), $path);
        }
        $this->assertSame(200, $this->post('?admin=iconupload&oks', ['nick' => 'нет пользователя'], false)['code']);
    }

    public function testRecipeEditSavesDisplayedFields(): void
    {
        $before = $this->dbValue('SELECT time_soil2 FROM kolhoz_plant2 WHERE id = 277');
        $this->extraHeaders = ['Referer: ' . TEST_BASE . '/?admin=recipes'];
        $this->post('?admin=recipes&edit=277', [
            'ok' => '1', 'name' => 'Рецепт', 'cena' => '12', 'count' => '3',
            'rating' => '7', 'ruby' => '9', 'time' => '4', 'level' => '2',
        ], false);
        $this->assertSame('9', (string)$this->dbValue('SELECT rubies FROM kolhoz_plant2 WHERE id = 277'));
        $this->assertSame('240', (string)$this->dbValue('SELECT time FROM kolhoz_plant2 WHERE id = 277'));
        $this->assertSame((string)$before, (string)$this->dbValue('SELECT time_soil2 FROM kolhoz_plant2 WHERE id = 277'));
    }



    public function testFishEditWithoutAbsentGrowthColumn(): void
    {
        $before = self::db()->query('SELECT `count`,`time`,time_soil FROM kolhoz_fish WHERE id=1')->fetch_assoc();
        $this->extraHeaders = ['Referer: ' . TEST_BASE . '/?admin=fish'];
        $this->post('?admin=fish&edit=1', [
            'ok' => '1', 'name' => 'Рыба', 'cena' => '12', 'rating' => '7', 'money' => '9', 'level' => '2',
            'count' => $before['count'], 'time' => $before['time'], 'time_soil' => $before['time_soil'],
        ], false);
        $this->assertSame('9', (string)$this->dbValue('SELECT money FROM kolhoz_fish WHERE id = 1'));
        $this->assertSame('7', (string)$this->dbValue('SELECT rating FROM kolhoz_fish WHERE id = 1'));
        $this->assertSame($before, self::db()->query('SELECT `count`,`time`,time_soil FROM kolhoz_fish WHERE id=1')->fetch_assoc());
    }

}
