<?php
final class CellarInitializationTest extends HttpTestCase
{
    public function testInitialVisitsFillOnlyMissingShelves(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_novice');
        foreach ([0,2,4] as $count) {
            self::db()->query('DELETE FROM kolhoz_polka2 WHERE id_user=2');
            for ($i=0;$i<$count;$i++) $this->dbExec("INSERT INTO kolhoz_polka2 (id_user,id_plant2,cultivator2) VALUES (2,0,'0')");
            $before=self::db()->query('SELECT id,id_plant2,cultivator2 FROM kolhoz_polka2 WHERE id_user=2 ORDER BY id')->fetch_all(MYSQLI_ASSOC);
            self::assertSame(200,$this->get('?mycellar',false)['code']);
            self::assertSame(4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
            $retained=self::db()->query("SELECT id,id_plant2,cultivator2 FROM kolhoz_polka2 WHERE id_user=2 AND cultivator2='0' ORDER BY id")->fetch_all(MYSQLI_ASSOC);
            self::assertSame($before,$retained);
            self::assertSame(4-$count,(int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2 AND cultivator2='1'"));
        }
    }
}
