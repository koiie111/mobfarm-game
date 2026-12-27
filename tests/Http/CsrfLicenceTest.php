<?php

final class CsrfLicenceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_novice');
        $this->dbExec('UPDATE kolhoz_user SET money=10000,rtime=0,gardener=0,trofim=0,workman=0 WHERE id=2');
    }

    private function state(): array
    {
        return self::db()->query('SELECT money,rtime FROM kolhoz_user WHERE id=2')->fetch_assoc();
    }

    public function testUnavailableLicenceNeverCharges(): void
    {
        $before=$this->state();
        foreach (['?licen','?licen&t=wrong','?licen&t='.$this->csrfToken()] as $path) {
            $this->assertSame(404,$this->get($path,false)['code']);
            $this->assertSame($before,$this->state());
        }
        $this->assertSame(403,$this->postRaw('?licen',[],false)['code']);
        $this->assertSame($before,$this->state());
        $this->assertSame(404,$this->post('?licen',[],false)['code']);
        $this->assertSame($before,$this->state());
    }
}
