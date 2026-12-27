<?php

// SEC-08.03.03: удалять подарок может владелец либо полный администратор.
final class GiftAuthorizationTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
    }

    private function gift(int $owner): int
    {
        $sender = (int)$this->user('t_mid')['id'];
        $this->dbExec("INSERT INTO kolhoz_gifts (id_user, id_kont, id_gift, time, msg) VALUES (?, ?, 3, 1, '')", [$owner, $sender]);
        return (int)self::db()->insert_id;
    }

    public function testOwnerCanDeleteOwnGift(): void
    {
        $owner = (int)$this->user('t_novice')['id'];
        $id = $this->gift($owner);
        $this->loginAs('t_novice');

        $this->get("?presents=$owner&del=$id&t=" . $this->csrfToken());
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_gifts WHERE id = ?', [$id]));
    }

    public function testDostupAloneCannotDeleteForeignGift(): void
    {
        $owner = (int)$this->user('t_novice')['id'];
        $id = $this->gift($owner);
        $this->setUser('t_rich', ['status' => 0, 'dostup' => 1]);
        $this->loginAs('t_rich');

        $this->get("?presents=$owner&del=$id&t=" . $this->csrfToken());
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_gifts WHERE id = ?', [$id]));
    }

    public function testAdminCanDeleteOnlyGiftOnOpenedProfile(): void
    {
        $owner = (int)$this->user('t_novice')['id'];
        $other = (int)$this->user('t_rich')['id'];
        $id = $this->gift($owner);
        $this->loginAs('t_admin');
        $token = $this->csrfToken();

        $this->get("?presents=$other&del=$id&t=$token");
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_gifts WHERE id = ?', [$id]));
        $this->get("?presents=$owner&del=$id&t=$token");
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_gifts WHERE id = ?', [$id]));
    }
}
