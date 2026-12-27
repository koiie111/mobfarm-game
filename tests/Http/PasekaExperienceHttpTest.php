<?php
final class PasekaExperienceHttpTest extends HttpTestCase
{
    public function testCollectionUsesUniversalBonusesBeforeCalendar(): void
    {
        self::resetDb();
        $now=time();
        $this->setUser('t_mid', ['level'=>40,'rating'=>0,'med'=>0,'paseka_time'=>$now+3600,'gardener'=>0,'trofim'=>0,'workman'=>0,
            'scarecrow_time'=>$now+3600,'vetriak_time'=>$now+3600,'time_drakon'=>$now+3600,'expdouble'=>date('D')]);
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user=3');
        $this->dbExec('DELETE FROM kolhoz_paseka_belts WHERE id_user=3');
        $this->dbExec('INSERT INTO kolhoz_paseka_belts (id_user, product, end_time) VALUES (3,1,?)', [$now-1]);
        $hive=(int)$this->dbValue('SELECT id FROM kolhoz_paseka_belts WHERE id_user=3');
        $this->loginAs('t_mid');
        $body=$this->get('?paseka',false)['body'];
        preg_match('~href=[\'"](\?paseka&extraction='.$hive.'&once=[a-f0-9]{64}&t=[a-f0-9]{64})[\'"]~',$body,$match);
        self::assertNotEmpty($match);
        $this->get($match[1],false);
        self::assertSame(1600000000,(int)$this->user('t_mid')['rating']);
        self::assertSame(1,(int)$this->user('t_mid')['med']);
    }
}
