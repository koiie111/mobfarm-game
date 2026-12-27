<?php

final class PondImagesTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
    }

    public function testPondAndFishSelectorsUseOnlyAvailableImages(): void
    {
        $user = (int)$this->user('t_mid')['id'];
        self::db()->query("UPDATE kolhoz_user SET level=50, seeder_f=1, last_plant_f=0 WHERE id=$user");
        self::db()->query("DELETE FROM kolhoz_ground_f WHERE id_user=$user");
        self::db()->query("INSERT INTO kolhoz_ground_f (id_user, id_plant, cultivator, time) VALUES ($user, 1, '1', UNIX_TIMESTAMP()+3600), ($user, 4, '1', UNIX_TIMESTAMP()+3600), ($user, 0, '1', 0), ($user, 0, '1', 0)");
        $rows = self::db()->query("SELECT id, id_plant FROM kolhoz_ground_f WHERE id_user=$user ORDER BY id")->fetch_all(MYSQLI_ASSOC);
        $before = self::db()->query("SELECT * FROM kolhoz_ground_f WHERE id_user=$user ORDER BY id")->fetch_all(MYSQLI_ASSOC);
        $this->loginAs('t_mid');
        foreach (['?f_myfarm', '?f_myfarm&change_plant', '?f_myfarm&seat=' . $rows[2]['id'], '?f_myfarm&seat_all'] as $route) {
            $result = $this->get($route);
            self::assertSame(200, $result['code'], $route);
            self::assertStringNotContainsString('images/noimage.svg', $result['body'], $route);
            self::assertStringContainsString('images/fish/4.png', $result['body'], $route);
            self::assertStringContainsString('images/fish/1.png', $result['body'], $route);
            self::assertStringNotContainsString('images/fish/ss-hrvst.png', $result['body'], $route);
        }
        $result = $this->get('?f_myfarm&soil=' . $rows[0]['id']);
        self::assertSame(200, $result['code']);
        self::assertStringNotContainsString('images/noimage.svg', $result['body']);
        self::assertStringContainsString('images/fish/1.png', $result['body']);
        self::assertSame($before, self::db()->query("SELECT * FROM kolhoz_ground_f WHERE id_user=$user ORDER BY id")->fetch_all(MYSQLI_ASSOC));
    }
}
