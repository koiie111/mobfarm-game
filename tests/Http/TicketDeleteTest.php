<?php

use PHPUnit\Framework\Attributes\DataProvider;

final class TicketDeleteTest extends HttpTestCase
{
    protected function setUp(): void { self::resetDb(); }

    private function createRecords(string $read): int
    {
        $this->dbExec("INSERT INTO kolhoz_tikets (id_user,id_who,msg,msg_otvet,`read`) VALUES ('3',0,'Вопрос','',?)", [$read]);
        $id = (int)self::db()->insert_id;
        $this->dbExec("INSERT INTO kolhoz_jalob (id,id_user,id_jalob,id_who,msg,msg_jalob,`read`) VALUES (?,'3','2',0,'Жалоба','', '0')", [$id]);
        return $id;
    }

    public static function listCases(): array { return [['0', '?tikets'], ['1', '?tikets&arhiv']]; }

    #[DataProvider('listCases')]
    public function testListDeletesTicketButNeverComplaint(string $read, string $path): void
    {
        $id = $this->createRecords($read);
        $this->loginAs('t_admin');
        $page = $this->get($path);
        self::assertStringContainsString('deletej=' . $id . '&t=', $page['body']);
        $delete = $path . '&deletej=' . $id;
        self::assertSame(403, $this->get($delete, false)['code']);
        self::assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_tikets WHERE id=?', [$id]));
        $this->get($delete . '&t=' . $this->csrfToken());
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_tikets WHERE id=?', [$id]));
        self::assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_jalob WHERE id=?', [$id]));
    }

    public function testCardLinkDeletesDisplayedTicketForSupport(): void
    {
        $id = $this->createRecords('0');
        $this->setUser('t_mid', ['status' => 1]);
        $this->loginAs('t_mid');
        $page = $this->get('?tikets&id=' . $id);
        self::assertSame(1, preg_match('/href=\x27([^\x27]*deltikets?=' . $id . '[^\x27]*)\x27/', $page['body'], $match));
        $path = html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
        $this->get($path);
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_tikets WHERE id=?', [$id]));
        self::assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_jalob WHERE id=?', [$id]));
    }

    public function testOrdinaryPlayerCannotDeleteEvenWithToken(): void
    {
        $id = $this->createRecords('0');
        $this->loginAs('t_novice');
        $token = $this->csrfToken();
        foreach (['?tikets&deletej=', '?tikets&id=' . $id . '&deltikets='] as $route) $this->get($route . $id . '&t=' . $token);
        self::assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_tikets WHERE id=?', [$id]));
        self::assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_jalob WHERE id=?', [$id]));
    }
}
