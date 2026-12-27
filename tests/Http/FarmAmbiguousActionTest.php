<?php
final class FarmAmbiguousActionTest extends HttpTestCase
{
    public function testTwoActionsAreRejectedBeforeEitherGroundChanges(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'money'=>1000,'rating'=>0,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_ground WHERE id_user=2');
        $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,soil,time,time_water,time_soil) VALUES (2,0,'0','0',0,0,0),(2,5,'1','1',?,0,?)",[time()+3600,time()+3600]);
        $ids=self::db()->query('SELECT id FROM kolhoz_ground WHERE id_user=2 ORDER BY id')->fetch_all(MYSQLI_NUM);
        $this->loginAs('t_novice');
        $before=self::db()->query('SELECT id,id_plant,cultivator,soil,time,time_water FROM kolhoz_ground WHERE id_user=2 ORDER BY id')->fetch_all(MYSQLI_ASSOC);
        $wallet=$this->user('t_novice');
        $path='?myfarm&cultivator='.$ids[0][0].'&water='.$ids[1][0];
        self::assertSame(403,$this->get($path.'&t=invalid',false)['code']);
        self::assertSame(400,$this->get($path.'&t='.$this->csrfToken(),false)['code']);
        self::assertSame($before,self::db()->query('SELECT id,id_plant,cultivator,soil,time,time_water FROM kolhoz_ground WHERE id_user=2 ORDER BY id')->fetch_all(MYSQLI_ASSOC));
        self::assertSame($wallet['money'],$this->user('t_novice')['money']);
        self::assertSame($wallet['rating'],$this->user('t_novice')['rating']);
    }
}
