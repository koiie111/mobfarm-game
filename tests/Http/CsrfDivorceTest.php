<?php

final class CsrfDivorceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->dbExec("UPDATE kolhoz_user SET brak=CASE id WHEN 3 THEN 't_rich' ELSE 't_mid' END WHERE id IN (3,4)");
        $this->loginAs('t_mid');
    }

    private function marriage(): array
    {
        return self::db()->query('SELECT id,brak FROM kolhoz_user WHERE id IN (3,4) ORDER BY id')->fetch_all(MYSQLI_ASSOC);
    }

    public function testMissingOrWrongTokenPreservesBothSpouses(): void
    {
        $before=$this->marriage();
        foreach (['?razvod','?razvod&t=wrong'] as $path) {
            $this->assertSame(403, $this->get($path, false)['code']);
            $this->assertSame($before, $this->marriage());
        }
        $this->assertSame(403, $this->postRaw('?razvod', [], false)['code']);
        $this->assertSame($before, $this->marriage());
    }

    public function testExistingLinkWithValidTokenDivorcesBoth(): void
    {
        $this->dbExec('DELETE FROM kolhoz_mail WHERE id_user=3 AND id_kont=4');
        $page=$this->get('?zags', false);
        $this->assertStringContainsString('?razvod&t='.$this->csrfToken(), $page['body']);
        $this->get('?razvod&t='.$this->csrfToken(), false);
        $this->assertSame([['id'=>'3','brak'=>''],['id'=>'4','brak'=>'']], $this->marriage());
        $this->assertSame(1, (int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_mail WHERE id_user=3 AND id_kont=4 AND type='to'"));
    }

    public function testMissingSpouseDoesNotCreateOrphanMail(): void
    {
        $this->dbExec("UPDATE kolhoz_user SET brak='gone' WHERE id=3");
        $count=$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail WHERE id_user=3');
        $this->get('?razvod&t='.$this->csrfToken(), false);
        $this->assertSame('', $this->user('t_mid')['brak']);
        $this->assertSame($count, $this->dbValue('SELECT COUNT(*) FROM kolhoz_mail WHERE id_user=3'));
    }

    public function testGuestCannotChangeMarriage(): void
    {
        $before=$this->marriage();
        unlink($this->jar());
        $this->get('?razvod', false);
        $this->assertSame($before, $this->marriage());
    }

}
