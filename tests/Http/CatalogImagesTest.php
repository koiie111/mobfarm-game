<?php

final class CatalogImagesTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
    }

    public function testCatalogPagesUseAvailableLocalImages(): void
    {
        $this->loginAs('t_mid');
        foreach (['?help=fishs', '?help=works', '?smiles'] as $route) {
            $response = $this->get($route);
            self::assertSame(200, $response['code']);
            self::assertStringNotContainsString('images/noimage.svg', $response['body']);
            self::assertStringNotContainsString("src='images/smiles/sss.php'", $response['body']);
            self::assertStringNotContainsString("src='images/smiles/.htaccess'", $response['body']);
        }
        $image = $this->get('images/noimage.svg');
        self::assertSame(200, $image['code']);
        self::assertStringContainsString('<svg ', $image['body']);
    }
    public function testCellarUsesRecipeArtInsteadOfPlantArt(): void
    {
        $this->setUser('t_mid', ['last_plant2'=>0, 'seeder2'=>1, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->dbExec('UPDATE kolhoz_plant2 SET level=1 WHERE id IN (277,282)');
        $this->dbExec("INSERT INTO kolhoz_polka2 (id_user,id_plant2,cultivator2,soil2,time,time_soil2) VALUES (3,282,'1','0',?,0)", [time()+3600]);
        $occupied = (int) self::db()->insert_id;
        $this->dbExec("INSERT INTO kolhoz_polka2 (id_user,id_plant2,cultivator2,soil2,time,time_soil2) VALUES (3,0,'1','0',0,0)");
        $free = (int) self::db()->insert_id;
        $this->loginAs('t_mid');
        foreach (['change_plant2', 'seat2='.$free, 'seat_all2', 'soil2='.$occupied, ''] as $view) {
            $page = $this->get('?mycellar&'.$view);
            self::assertSame(200, $page['code'], $view);
            self::assertStringNotContainsString('images/plants/282.png', $page['body'], $view);
            self::assertStringContainsString("src='images/recipes/282.png'", $page['body'], $view);
            if (in_array($view, ['change_plant2', 'seat2='.$free, 'seat_all2'], true)) {
                self::assertStringContainsString("src='images/recipes/277.png'", $page['body'], $view);
            }
        }
    }

    public function testMessageSmileyCannotRequestExecutablePath(): void
    {
        self::db()->query("INSERT INTO kolhoz_smiles (name, img) VALUES ('QUNSAFESMILEQ', 'sss.php')");
        $me = (int)$this->user('t_mid')['id'];
        $other = (int)$this->user('t_rich')['id'];
        $stmt = self::db()->prepare("INSERT INTO kolhoz_mail (id_user, id_kont, time, msg, `read`, type) VALUES (?, ?, 1, 'QUNSAFESMILEQ', '0', 'to')");
        $stmt->bind_param('ii', $me, $other);
        $stmt->execute();
        $id = self::db()->insert_id;
        $this->loginAs('t_mid');
        $response = $this->get('?mail&msg=' . $id);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString("<img src='images/noimage.svg' alt='o'/>", $response['body']);
        self::assertStringNotContainsString("src='images/smiles/sss.php'", $response['body']);
    }

    public function testSettingsAndHouseUseLocalArt(): void
    {
        $this->loginAs('t_mid');
        foreach (['?mysetting', '?myhouse'] as $route) {
            $response = $this->get($route);
            self::assertSame(200, $response['code']);
            self::assertStringNotContainsString('images/noimage.svg', $response['body']);
            foreach (['iprofes.ru', 'ico.emwap.ru', 'vip-kh.mobi', 'mkolhoz.mobi'] as $host) {
                self::assertStringNotContainsString($host, $response['body']);
            }
        }
    }

}
