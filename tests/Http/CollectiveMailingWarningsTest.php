<?php

final class CollectiveMailingWarningsTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->extraHeaders = ['Referer: ' . TEST_BASE . '/?collective=1&mailing'];
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user IN (2, 4, 999999)');
        $this->dbExec('INSERT INTO kolhoz_collective_user (id_collective, id_user, status) VALUES (1, 2, 3), (1, 4, 7), (1, 999999, 7)');
        $this->dbExec('DELETE FROM kolhoz_mail WHERE id_kont = 3');
    }

    public function testCheckboxLimitsDeliveryToManagement(): void
    {
        $this->post('?collective=1&mailing', ['text' => 'Тест', 'onlyDirection' => 'on'], false);
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail WHERE id_kont = 3 AND id_user = 2'));
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail WHERE id_kont = 3 AND id_user = 4'));
    }

    public function testUncheckedCheckboxIncludesMembersButSkipsDeletedUsers(): void
    {
        $this->post('?collective=1&mailing', ['text' => 'Тест'], false);
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail WHERE id_kont = 3 AND id_user = 2'));
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail WHERE id_kont = 3 AND id_user = 4'));
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail WHERE id_kont = 3 AND id_user IN (0, 999999)'));
    }
}
