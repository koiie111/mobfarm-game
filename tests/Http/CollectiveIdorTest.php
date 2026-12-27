<?php

// SEC-08.03.02.02: действие председателя не меняет другие колхозы.
final class CollectiveIdorTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
    }

    public function testEnlargeChangesOnlyCurrentCollective(): void
    {
        $this->dbExec("INSERT INTO kolhoz_collective (name, rubies, users_add) VALUES ('Второй колхоз', 777, 2)");
        $other = (int)self::db()->insert_id;
        $this->loginAs('t_mid');

        $this->get($this->confirmedCouncilAction('?collective=1&selsovet&enlarge=1'));

        $this->assertSame(1, (int)$this->dbValue('SELECT users_add FROM kolhoz_collective WHERE id = 1'));
        $this->assertSame(9400, (int)$this->dbValue('SELECT rubies FROM kolhoz_collective WHERE id = 1'));
        $this->assertSame(2, (int)$this->dbValue('SELECT users_add FROM kolhoz_collective WHERE id = ?', [$other]));
        $this->assertSame(777, (int)$this->dbValue('SELECT rubies FROM kolhoz_collective WHERE id = ?', [$other]));
    }

    public function testOrdinaryMemberCannotEnlargeCollective(): void
    {
        $this->loginAs('t_rich');
        $this->get('?collective=1&selsovet&enlarge=1&ok&t=' . $this->csrfToken());

        $this->assertSame(0, (int)$this->dbValue('SELECT users_add FROM kolhoz_collective WHERE id = 1'));
        $this->assertSame(10000, (int)$this->dbValue('SELECT rubies FROM kolhoz_collective WHERE id = 1'));
    }

    public function testCouncilModerationCannotDeletePostOfAnotherCollective(): void
    {
        $this->dbExec("INSERT INTO kolhoz_collective (name) VALUES ('Второй колхоз')");
        $other = (int)self::db()->insert_id;
        $author = (int)$this->user('t_rich')['id'];
        $this->dbExec("INSERT INTO kolhoz_collective_chat (id_collective, id_user, msg, time) VALUES (?, ?, 'чужая запись', 1)", [$other, $author]);
        $post = (int)self::db()->insert_id;
        $this->loginAs('t_mid');

        $this->get('?collective=' . $other . '&selsovet&del_komm=' . $post . '&t=' . $this->csrfToken());
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_chat WHERE id = ?', [$post]));
    }
}
