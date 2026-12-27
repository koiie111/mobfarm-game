<?php

// SEC-08.03.03.03.02: развод меняет запись второго питомца только при взаимной связи.
final class IdorPetDivorceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
    }

    public function testStalePartnerIdDoesNotChangeAnotherPlayersPet(): void
    {
        $me = (int)$this->user('t_mid')['id'];
        $other = (int)$this->user('t_rich')['id'];
        $this->dbExec("INSERT INTO Grey_Pet (id_user, id_pet, name, rating, level, water, corm, brak) VALUES (?, 1, 'Мой', 0, 0, 0, 0, ?)", [$me, $other]);
        $this->dbExec("INSERT INTO Grey_Pet (id_user, id_pet, name, rating, level, water, corm, brak) VALUES (?, 1, 'Чужой', 0, 0, 0, 0, 99)", [$other]);

        $this->get('?Pet&Razvod&t=' . $this->csrfToken());

        $this->assertSame(0, (int)$this->dbValue('SELECT brak FROM Grey_Pet WHERE id_user = ?', [$me]));
        $this->assertSame(99, (int)$this->dbValue('SELECT brak FROM Grey_Pet WHERE id_user = ?', [$other]));
    }

    public function testReciprocalPartnerIsDivorced(): void
    {
        $me = (int)$this->user('t_mid')['id'];
        $other = (int)$this->user('t_rich')['id'];
        $this->dbExec("INSERT INTO Grey_Pet (id_user, id_pet, name, rating, level, water, corm, brak) VALUES (?, 1, 'Мой', 0, 0, 0, 0, ?)", [$me, $other]);
        $this->dbExec("INSERT INTO Grey_Pet (id_user, id_pet, name, rating, level, water, corm, brak) VALUES (?, 1, 'Другой', 0, 0, 0, 0, ?)", [$other, $me]);

        $this->get('?Pet&Razvod&t=' . $this->csrfToken());

        $this->assertSame(0, (int)$this->dbValue('SELECT brak FROM Grey_Pet WHERE id_user = ?', [$me]));
        $this->assertSame(0, (int)$this->dbValue('SELECT brak FROM Grey_Pet WHERE id_user = ?', [$other]));
    }
}
