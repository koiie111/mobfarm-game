<?php

final class CsrfGetArenaTurnTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $future=time()+600;
        $this->dbExec('UPDATE kolhoz_user SET arena1=1, arena2=100, arena2max=100, arena2time=? WHERE id IN (3,4)', [$future]);
        $this->dbExec("INSERT INTO arena (lider,oponent,status,min_lvl,max_lvl,id_lider,arena1,arena2,arena3,arena4,arena5,hp,timer) VALUES ('t_mid','t_rich','off',0,0,3,0,0,0,0,0,0,?)", [$future]);
        $this->dbExec("INSERT INTO tmp_arena (usr,oponent,step,id_user,protect,time,losetime,attack) VALUES ('t_mid','t_rich','not',3,'nogi','','',''),('t_rich','t_mid','not',4,'nogi','','','')");
    }

    public function testVictoryExperienceDoublesOnSelectedDay(): void
    {
        $this->dbExec('UPDATE kolhoz_user SET arena1=10, arena2=100, arena3=1, arena4=1, arena5=1, arena_win=2, rating=0, expdouble=? WHERE id=3', [date('D')]);
        $this->dbExec('UPDATE kolhoz_user SET arena2=1 WHERE id=4');
        $this->post('?go_boy&udar', ['once'=>$this->renderedActionToken('?go_boy'), 'a_kuda'=>'golova','p_kuda'=>'body']);
        $this->assertSame(452, (int)$this->user('t_mid')['rating']);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM arena'));
    }

    public function testVictoryExperienceIsUnchangedOnOrdinaryDay(): void
    {
        $this->dbExec('UPDATE kolhoz_user SET arena1=10, arena2=100, arena3=1, arena4=1, arena5=1, arena_win=2, rating=0, expdouble=? WHERE id=3', [date('D', strtotime('+1 day'))]);
        $this->dbExec('UPDATE kolhoz_user SET arena2=1 WHERE id=4');
        $this->post('?go_boy&udar', ['once'=>$this->renderedActionToken('?go_boy'), 'a_kuda'=>'golova','p_kuda'=>'body']);
        $this->assertSame(226, (int)$this->user('t_mid')['rating']);
    }

    public function testVictoryPreservesLargeExactExperience(): void
    {
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user=3');
        $this->dbExec('UPDATE kolhoz_user SET arena1=10, arena2=100, arena3=?, arena4=1, arena5=1, arena_win=1, rating=0, expdouble=? WHERE id=3', ['9007199254740993000',date('D')]);
        $this->dbExec('UPDATE kolhoz_user SET arena2=1 WHERE id=4');
        $this->post('?go_boy&udar', ['once'=>$this->renderedActionToken('?go_boy'), 'a_kuda'=>'golova','p_kuda'=>'body']);
        self::assertSame('18014398509481986224', test_amount($this->user('t_mid')['rating']));
    }

    public function testVictoryPreservesLargeCollectiveContribution(): void
    {
        $this->dbExec('UPDATE kolhoz_user SET arena1=10, arena2=100, arena3=?, arena4=1, arena5=1, arena_win=1, rating=0, expdouble=? WHERE id=3', ['9007199254740993',date('D')]);
        $this->dbExec('UPDATE kolhoz_user SET arena2=1 WHERE id=4');
        $this->post('?go_boy&udar', ['once'=>$this->renderedActionToken('?go_boy'), 'a_kuda'=>'golova','p_kuda'=>'body']);
        self::assertSame('18014398509482210', test_amount($this->user('t_mid')['rating']));
        self::assertSame('2882303761517153600', (string)$this->dbValue('SELECT count FROM kolhoz_collective_rating WHERE id_user=3 ORDER BY id DESC LIMIT 1'));
    }

    public function testVictoryRollsBackWhenCollectiveJournalCannotFitAward(): void
    {
        $this->dbExec('UPDATE kolhoz_user SET arena1=10, arena2=100, arena3=?, arena4=1, arena5=1, arena_win=1, rating=0, expdouble=? WHERE id=3', ['9007199254740993000',date('D')]);
        $this->dbExec('UPDATE kolhoz_user SET arena2=1 WHERE id=4');
        self::assertSame(500, $this->post('?go_boy&udar', ['once'=>$this->renderedActionToken('?go_boy'), 'a_kuda'=>'golova','p_kuda'=>'body'], false)['code']);
        self::assertSame('0', test_amount($this->user('t_mid')['rating']));
        self::assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM arena'));
    }

    public function testVictoryAppliesUniversalBonusesBeforeCalendar(): void
    {
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user=3');
        $this->dbExec('UPDATE kolhoz_user SET arena1=10, arena2=100, arena3=1, arena4=1, arena5=1, arena_win=2, rating=0, expdouble=?, scarecrow_time=?, vetriak_time=?, time_drakon=? WHERE id=3', [date('D'),time()+3600,time()+3600,time()+3600]);
        $this->dbExec('UPDATE kolhoz_user SET arena2=1 WHERE id=4');
        $this->post('?go_boy&udar', ['once'=>$this->renderedActionToken('?go_boy'), 'a_kuda'=>'golova','p_kuda'=>'body']);
        self::assertSame(3616, (int)$this->user('t_mid')['rating']);
    }

    private function assertUnchanged(): void
    {
        $this->assertSame('not', (string)$this->dbValue("SELECT step FROM tmp_arena WHERE usr='t_mid'"));
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM msg_arena'));
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM arena'));
        $this->assertSame('100', (string)$this->dbValue('SELECT arena2 FROM kolhoz_user WHERE id=4'));
    }

    public function testGetAndPostWithoutTokenDoNotMoveOrDeleteBattle(): void
    {
        $this->assertSame(403, $this->get('?go_boy&udar', false)['code']);
        $this->assertUnchanged();
        $this->assertSame(403, $this->get('?go_boy&udar&t=wrong', false)['code']);
        $this->assertUnchanged();
        $this->assertSame(403, $this->postRaw('?go_boy&udar', ['a_kuda'=>'golova','p_kuda'=>'body'], false)['code']);
        $this->assertUnchanged();
    }

    public function testTokenisedGetCannotPerformTurn(): void
    {
        $this->assertSame(405, $this->get('?go_boy&udar&t='.$this->csrfToken(), false)['code']);
        $this->assertUnchanged();
    }

    public function testValidPostPerformsTurn(): void
    {
        $this->assertSame(200, $this->post('?go_boy&udar', ['once'=>$this->renderedActionToken('?go_boy'), 'a_kuda'=>'golova','p_kuda'=>'body'], false)['code']);
        $this->assertSame('yes', (string)$this->dbValue("SELECT step FROM tmp_arena WHERE usr='t_mid'"));
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM msg_arena'));
        $this->assertLessThan(100, (int)$this->dbValue('SELECT arena2 FROM kolhoz_user WHERE id=4'));
    }

    public function testForeignOrMismatchedBattleDoesNotChangeAnyTarget(): void
    {
        $this->dbExec("UPDATE arena SET lider='t_admin'");
        $this->assertSame(409, $this->post('?go_boy&udar', ['a_kuda'=>'golova','p_kuda'=>'body'], false)['code']);
        $this->assertUnchanged();
        $this->dbExec("UPDATE arena SET lider='t_mid'");
        $this->dbExec("UPDATE tmp_arena SET oponent='t_admin' WHERE usr='t_mid'");
        $this->assertSame(409, $this->post('?go_boy&udar', ['a_kuda'=>'golova','p_kuda'=>'body'], false)['code']);
        $this->assertUnchanged();
    }


    public function testInvalidInputAndExpiredBattleDoNotMutate(): void
    {
        $this->assertSame(400, $this->post('?go_boy&udar', ['a_kuda'=>['golova'],'p_kuda'=>'body'], false)['code']);
        $this->assertUnchanged();
        $this->dbExec('UPDATE arena SET timer=?', [time()-1]);
        $this->assertSame(409, $this->post('?go_boy&udar', ['a_kuda'=>'golova','p_kuda'=>'body'], false)['code']);
        $this->assertUnchanged();
    }

    public function testOldTurnFormCannotMoveAgainAfterTurnReturns(): void
    {
        $form = ['once'=>$this->renderedActionToken('?go_boy'), 'a_kuda'=>'golova', 'p_kuda'=>'body'];
        self::assertSame(200, $this->post('?go_boy&udar', $form, false)['code']);
        $this->dbExec("UPDATE tmp_arena SET step='not' WHERE usr='t_mid'");
        $hp = $this->user('t_rich')['arena2'];
        self::assertSame(409, $this->post('?go_boy&udar', $form, false)['code']);
        self::assertSame($hp, $this->user('t_rich')['arena2']);
        self::assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM msg_arena'));
    }

    public function testOpponentCanMakeValidTurn(): void
    {
        $this->dbExec("UPDATE arena SET lider='t_rich', oponent='t_mid'");
        $this->assertSame(200, $this->post('?go_boy&udar', ['once'=>$this->renderedActionToken('?go_boy'), 'a_kuda'=>'golova','p_kuda'=>'body'], false)['code']);
        $this->assertSame('yes', (string)$this->dbValue("SELECT step FROM tmp_arena WHERE usr='t_mid'"));
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM msg_arena'));
    }

    public function testZeroHpCannotBeResolvedWithoutTokenButNavigationStillResolves(): void
    {
        $this->dbExec('UPDATE kolhoz_user SET arena2=0, arena2max=0 WHERE id=3');
        $this->dbExec("UPDATE arena SET lider='t_rich', oponent='t_mid'");
        $this->assertSame(403, $this->get('?go_boy&udar', false)['code']);
        $this->assertUnchanged();
        $this->assertSame(200, $this->get('?go_boy', false)['code']);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM arena'));
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM tmp_arena'));
    }
}
