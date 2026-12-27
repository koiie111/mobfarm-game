<?php

final class ZagsConsentTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->dbExec("UPDATE kolhoz_user SET brak='',pol=CASE id WHEN 3 THEN '1' ELSE '0' END,gardener=0,trofim=0,workman=0 WHERE id IN (2,3,4)");
        $this->dbExec("INSERT INTO zags (id,date,`on`,ona,onyes,onayes,avtor) VALUES (9001,?,'t_mid','t_rich','','','t_mid')", [time()+300]);
        $this->loginAs('t_mid');
    }

    private function state(): array
    {
        return [self::db()->query('SELECT id,onyes,onayes FROM zags ORDER BY id')->fetch_all(MYSQLI_ASSOC),
            self::db()->query('SELECT id,brak FROM kolhoz_user WHERE id IN (2,3,4) ORDER BY id')->fetch_all(MYSQLI_ASSOC)];
    }

    public function testNoTokenCannotConsent(): void
    {
        $before=$this->state();
        $this->assertSame(403,$this->get('?action=ees',false)['code']);
        $this->assertSame($before,$this->state());
        $this->assertSame(403,$this->get('?action=ees&t=wrong',false)['code']);
        $this->assertSame($before,$this->state());
    }

    public function testBothParticipantsConsentOnceAndMarry(): void
    {
        $page=$this->get('?action',false);
        $this->assertStringContainsString('?action=ees&t='.$this->csrfToken(),$page['body']);
        $this->assertSame(200,$this->get('?action=ees&t='.$this->csrfToken(),false)['code']);
        [$requests,$users]=$this->state();
        $this->assertSame('yes',$requests[0]['onyes']);
        $this->assertSame('',$requests[0]['onayes']);
        $this->get('?action=ees&t='.$this->csrfToken(),false);
        $this->assertSame([$requests,$users],$this->state());
        $this->newSession();
        $this->loginAs('t_rich');
        $this->get('?action=ees&t='.$this->csrfToken(),false);
        [$requests,$users]=$this->state();
        $this->assertSame([],$requests);
        $this->assertSame('t_rich',$users[1]['brak']);
        $this->assertSame('t_mid',$users[2]['brak']);
        $this->get('?action=ees&t='.$this->csrfToken(),false);
        $this->assertSame([$requests,$users],$this->state());
    }

    public function testOutsiderAndWrongTimeCannotConsent(): void
    {
        $before=$this->state();
        $this->dbExec('UPDATE zags SET date=? WHERE id=9001',[time()+1200]);
        $this->get('?action=ees&t='.$this->csrfToken(),false);
        $this->assertSame($before,$this->state());
        $this->dbExec('UPDATE zags SET date=? WHERE id=9001',[time()-1]);
        $this->get('?action=ees&t='.$this->csrfToken(),false);
        $this->assertSame($before,$this->state());
        $this->dbExec('UPDATE zags SET date=? WHERE id=9001',[time()+300]);
        $this->newSession();
        $this->loginAs('t_novice');
        $this->get('?action=ees&t='.$this->csrfToken(),false);
        $this->assertSame($before,$this->state());
    }
    public function testExistingMarriageCannotBeOverwritten(): void
    {
        $this->dbExec("UPDATE kolhoz_user SET brak='t_novice' WHERE id=4");
        $this->dbExec("UPDATE zags SET onayes='yes' WHERE id=9001");
        $before=$this->state();
        $this->get('?action=ees&t='.$this->csrfToken(),false);
        $this->assertSame($before,$this->state());
    }

    public function testNamesDetermineConsentNotChangedGender(): void
    {
        $this->dbExec("UPDATE kolhoz_user SET pol='0' WHERE id=3");
        $this->get('?action=ees&t='.$this->csrfToken(),false);
        [$requests]=$this->state();
        $this->assertSame('yes',$requests[0]['onyes']);
        $this->assertSame('',$requests[0]['onayes']);
    }

}
