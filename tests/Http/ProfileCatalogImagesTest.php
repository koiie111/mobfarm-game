<?php

final class ProfileCatalogImagesTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
    }

    public function testActiveCatalogAndProfileRoutesUseFallbackWithoutChangingObjects(): void
    {
        $target = (int)$this->user('t_rich')['id'];
        $db = self::db();
        $db->query("INSERT INTO kolhoz_plant (id, name, level, time) VALUES (99999, 'Анонимная культура', 1, 60)");
        $db->query("INSERT INTO zadaniy (id_plant, level, count, priz) VALUES (99999, 1, 1, 1)");
        foreach (['kolhoz_ground' => 99999, 'kolhoz_pond' => 1, 'kolhoz_mest' => 1] as $table => $plant) {
            $db->query("INSERT INTO `$table` (id_user, id_plant) VALUES ($target, $plant)");
        }
        $db->query("INSERT INTO kolhoz_polka2 (id_user, id_plant2) VALUES ($target, 282)");
        $counts = [];
        foreach (['kolhoz_ground', 'kolhoz_pond', 'kolhoz_mest', 'kolhoz_polka2'] as $table) {
            $counts[$table] = $db->query("SELECT COUNT(*) FROM `$table` WHERE id_user=$target")->fetch_row()[0];
        }
        $this->loginAs('t_mid');
        $expected = [
            '?help=plants'=>'images/noimage.svg', '?quest'=>'images/noimage.svg',
            '?uf='.$target=>'images/noimage.svg', '?uo='.$target=>'images/fish/1.png',
            '?uc='.$target=>'images/recipes/282.png', '?uw='.$target=>'images/works/1.png',
        ];
        foreach ($expected as $route=>$image) {
            $response = $this->get($route);
            self::assertSame(200, $response['code'], $route);
            self::assertStringContainsString($image, $response['body'], $route);
        }
        foreach ($counts as $table => $count) {
            self::assertSame($count, $db->query("SELECT COUNT(*) FROM `$table` WHERE id_user=$target")->fetch_row()[0]);
        }
    }
}
