<?php
final class CellarAmbiguousActionTest extends HttpTestCase
{
    public function testTwoActionsAreRejectedBeforeShelfInitializationOrChanges(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'money'=>1000,'rating'=>0,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2');
        $this->dbExec("INSERT INTO kolhoz_polka2 (id_user,id_plant2,cultivator2,soil2,time,time_water2,time_soil2) VALUES (2,0,'0','0',0,0,0),(2,5,'1','1',?,0,?)",[time()+3600,time()+3600]);
        $ids=self::db()->query('SELECT id FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id')->fetch_all(MYSQLI_NUM);
        $this->loginAs('t_novice');
        $before=self::db()->query('SELECT id,id_plant2,cultivator2,soil2,time,time_water2 FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id')->fetch_all(MYSQLI_ASSOC);
        $wallet=$this->user('t_novice');
        $path='?mycellar&cultivator2='.$ids[0][0].'&water2='.$ids[1][0];
        self::assertSame(403,$this->get($path.'&t=invalid',false)['code']);
        self::assertSame(400,$this->get($path.'&t='.$this->csrfToken(),false)['code']);
        self::assertSame($before,self::db()->query('SELECT id,id_plant2,cultivator2,soil2,time,time_water2 FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id')->fetch_all(MYSQLI_ASSOC));
        self::assertSame($wallet['money'],$this->user('t_novice')['money']); self::assertSame($wallet['rating'],$this->user('t_novice')['rating']);
    }
    public function testBulkHarvestAndCultivateAreRejectedBeforeInitialization(): void
    {
        self::resetDb();
        $this->setUser('t_novice', ['level'=>99, 'harvester2'=>1, 'cultivator2'=>1, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2');
        $this->dbExec("INSERT INTO kolhoz_polka2 (id_user,id_plant2,cultivator2,soil2,time) VALUES (2,0,'0','0',0)");
        $this->loginAs('t_novice');
        $path='?mycellar&harvest_all2&cultivator_all2';
        $before=(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE user_id=2');
        self::assertSame(403, $this->get($path.'&t=invalid', false)['code']);
        self::assertSame(400, $this->get($path.'&t='.$this->csrfToken(), false)['code']);
        self::assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
        self::assertSame($before, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE user_id=2'));
    }
}
