<?php

final class CsrfDailyGiftTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_novice');
        $this->dbExec('UPDATE kolhoz_user SET podarok=0,pod=0,timepodarok=?,money=1000,rubies=1000,gardener=0,trofim=0,workman=0 WHERE id=2', [time()+86400]);
    }

    private function state(): array
    {
        return self::db()->query('SELECT money,rubies,podarok,pod,hydropinics_time,hydropinics_type,botanik FROM kolhoz_user WHERE id=2')->fetch_assoc();
    }

    public function testMissingOrWrongTokenDoesNotClaim(): void
    {
        $before=$this->state();
        foreach (['?podarok','?podarok&t=wrong'] as $path) {
            $this->assertSame(403, $this->get($path, false)['code']);
            $this->assertSame($before, $this->state());
        }
        $this->assertSame(403, $this->postRaw('?podarok&take', ['take'=>'1'], false)['code']);
        $this->assertSame($before, $this->state());
    }

    public function testValidTokenClaimsOnceWithExistingAmounts(): void
    {
        $once = $this->renderedActionToken('?podarok=view');
        $path = '?podarok&take&t='.$this->csrfToken().'&once='.$once;
        $this->assertSame(200, $this->get($path, false)['code']);
        $after=$this->state();
        $this->assertSame('101000', test_amount($after['money']));
        $this->assertSame('1100', test_amount($after['rubies']));
        $this->assertGreaterThan(time(), (int)$after['podarok']);
        $this->assertSame(409, $this->get($path, false)['code']);
        $this->assertSame($after, $this->state());
        $this->dbExec('UPDATE kolhoz_user SET podarok=0 WHERE id=2');
        $beforeNext = $this->state();
        $this->assertSame(409, $this->get($path, false)['code']);
        $this->assertSame($beforeNext, $this->state());
        $next = $this->renderedActionToken('?podarok=view');
        $this->post('?podarok&take', ['once' => $next]);
        self::assertSame('1300', test_amount($this->state()['rubies']));
    }

    public function testExistingPostFormWithTokenStillClaims(): void
    {
        $once = $this->renderedActionToken('?podarok&t='.$this->csrfToken());
        $this->assertSame(200, $this->post('?podarok&take', ['once'=>$once], false)['code']);
        $this->assertSame('1100', test_amount($this->state()['rubies']));
    }
}
