<?php

final class AchievementFreshnessTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->dbExec('UPDATE kolhoz_user SET pugach=407,pgdlevel=3,gardener=0,trofim=0,workman=0 WHERE id IN (3,4)');
        $this->loginAs('t_mid');
    }

    public function testFirstOwnAchievementPageUsesCurrentProgress(): void
    {
        $page=$this->get('?dostig=3',false);
        $this->assertMatchesRegularExpression('~Пугач</span>.*?\\(4\\).*?407</span>.*?/1000~s', $page['body']);
        $this->assertSame('4',(string)self::db()->query('SELECT pgdlevel FROM kolhoz_user WHERE id=3')->fetch_row()[0]);
        $row=self::db()->query('SELECT dostig, tdlevel + sdlevel + vdlevel + agdlevel + gdlevel + bdlevel + pdlevel + ppdlevel + kdlevel + pgdlevel AS actual FROM kolhoz_user WHERE id=3')->fetch_assoc();
        $this->assertSame((string)$row['actual'], (string)$row['dostig']);
        $this->assertStringContainsString("Всего очков достижений: <span class='title'>".$row['actual']."</span>",$page['body']);
    }

    public function testViewingAnotherPlayerDoesNotRecalculateTheirProgress(): void
    {
        $page=$this->get('?dostig=4',false);
        $this->assertMatchesRegularExpression('~Пугач</span>.*?\\(3\\).*?407</span>.*?/200~s', $page['body']);
        $this->assertSame('3',(string)self::db()->query('SELECT pgdlevel FROM kolhoz_user WHERE id=4')->fetch_row()[0]);
    }
}
