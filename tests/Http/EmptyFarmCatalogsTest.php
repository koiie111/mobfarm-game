<?php

use PHPUnit\Framework\Attributes\DataProvider;

final class EmptyFarmCatalogsTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>99, 'sv'=>0, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_mid');
        $this->get('?f_myfarm', false);
    }

    public static function catalogs(): array
    {
        return [
            ['kolhoz_plant2','?mycellar&change_plant2','kolhoz_polka2'],
            ['kolhoz_soil2','?mycellar&change_soil2','kolhoz_polka2'],
            ['kolhoz_fish','?f_myfarm&change_plant','kolhoz_ground_f'],
            ['kolhoz_korm','?f_myfarm&change_soil','kolhoz_ground_f'],
            ['kolhoz_pet','?mypetfarm&buy=%d','kolhoz_petground'],
            ['kolhoz_tree','?mytreefarm&buy=%d','kolhoz_treeground'],
        ];
    }

    #[DataProvider('catalogs')]
    public function testEmptyCatalogViewDoesNotChangeObjects(string $catalog, string $path, string $table): void
    {
        $this->dbExec("DELETE FROM `$catalog`");
        if (str_contains($path, '%d')) $this->dbExec("UPDATE `$table` SET id_pet=0 WHERE id_user=3");
        $rows=self::db()->query("SELECT * FROM `$table` WHERE id_user=3 ORDER BY id")->fetch_all(MYSQLI_ASSOC);
        self::assertNotEmpty($rows);
        $response=$this->get(str_replace('%d', (string)$rows[0]['id'], $path), false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString(in_array($catalog, ['kolhoz_soil2', 'kolhoz_korm'], true) ? 'Выбери' : 'Список пуст', $response['body']);
        self::assertSame($rows, self::db()->query("SELECT * FROM `$table` WHERE id_user=3 ORDER BY id")->fetch_all(MYSQLI_ASSOC));
    }
}
