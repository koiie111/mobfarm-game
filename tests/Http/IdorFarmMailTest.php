<?php

// SEC-08.03.01: id объекта не даёт доступа к данным другого игрока.
final class IdorFarmMailTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
    }

    public function testForeignGroundAndCellarShelfRemainUnchanged(): void
    {
        $other = (int)$this->user('t_rich')['id'];
        $this->dbExec('INSERT INTO kolhoz_ground (id_user, id_plant, cultivator) VALUES (?, 0, 1)', [$other]);
        $ground = (int)self::db()->insert_id;
        $this->dbExec('INSERT INTO kolhoz_polka2 (id_user, id_plant2, cultivator2) VALUES (?, 0, 1)', [$other]);
        $shelf = (int)self::db()->insert_id;

        $token = '&t=' . $this->csrfToken();
        $this->get("?myfarm&seat=$ground&select=1$token");
        $this->get("?mycellar&seat2=$shelf&select=1$token");

        $this->assertSame(0, (int)$this->dbValue('SELECT id_plant FROM kolhoz_ground WHERE id = ?', [$ground]));
        $this->assertSame(0, (int)$this->dbValue('SELECT id_plant2 FROM kolhoz_polka2 WHERE id = ?', [$shelf]));
    }

    public function testForeignMailCannotBeDeletedById(): void
    {
        $other = (int)$this->user('t_rich')['id'];
        $this->dbExec("INSERT INTO kolhoz_mail (id_user, id_kont, time, msg, type) VALUES (?, 3, 1, 'чужое', 'to')", [$other]);
        $id = (int)self::db()->insert_id;
        $this->get('?mail&del=' . $id . '&t=' . $this->csrfToken());
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail WHERE id = ?', [$id]));
    }

    public function testReadingOwnMailDoesNotMarkNextPlayersMailRead(): void
    {
        $me = (int)$this->user('t_mid')['id'];
        $other = (int)$this->user('t_rich')['id'];
        $this->dbExec("INSERT INTO kolhoz_mail (id_user, id_kont, time, msg, `read`, type) VALUES (?, ?, 1, 'моё', '0', 'to')", [$me, $other]);
        $mine = (int)self::db()->insert_id;
        $this->dbExec("INSERT INTO kolhoz_mail (id_user, id_kont, time, msg, `read`, type) VALUES (?, 1, 1, 'другое', '0', 'to')", [$other]);
        $foreign = (int)self::db()->insert_id;
        $this->assertSame($mine + 1, $foreign);

        $response = $this->get('?mail&msg=' . $mine, false);
        $this->assertSame(1, (int)$this->dbValue('SELECT `read` FROM kolhoz_mail WHERE id = ?', [$mine]), $response['url'] . ' ' . substr(strip_tags($response['body']), 0, 300));
        $this->assertSame(0, (int)$this->dbValue('SELECT `read` FROM kolhoz_mail WHERE id = ?', [$foreign]));
    }

    public function testReadingOwnMailStillMarksItsSentCopyRead(): void
    {
        $me = (int)$this->user('t_mid')['id'];
        $other = (int)$this->user('t_rich')['id'];
        $this->dbExec("INSERT INTO kolhoz_mail (id_user, id_kont, time, msg, `read`, type) VALUES (?, ?, 1, 'моё', '0', 'to')", [$me, $other]);
        $mine = (int)self::db()->insert_id;
        $this->dbExec("INSERT INTO kolhoz_mail (id_user, id_kont, time, msg, `read`, type) VALUES (?, ?, 1, 'моё', '0', 'at')", [$other, $me]);
        $copy = (int)self::db()->insert_id;
        $this->assertSame($mine + 1, $copy);

        $this->get('?mail&msg=' . $mine);
        $this->assertSame(1, (int)$this->dbValue('SELECT `read` FROM kolhoz_mail WHERE id = ?', [$mine]));
        $this->assertSame(1, (int)$this->dbValue('SELECT `read` FROM kolhoz_mail WHERE id = ?', [$copy]));
    }

}
