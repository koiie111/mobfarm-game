<?php
require_once __DIR__.'/../Support/FieldSoilLinks.php';
final class BulkSoilEconomyTest extends HttpTestCase
{
    use FieldSoilLinks;
    private function soilRows(string $sql): array
    {
        return self::db()->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    private function prepare(bool $cellar, string $balance='200'): array
    {
        self::resetDb();
        $suffix=$cellar?'2':''; $table=$cellar?'kolhoz_polka2':'kolhoz_ground';
        $soil=(int)$this->dbValue("SELECT MIN(id) FROM `kolhoz_soil$suffix`");
        $plant=(int)$this->dbValue("SELECT MIN(id) FROM `kolhoz_plant$suffix`");
        self::assertGreaterThan(0,$soil); self::assertGreaterThan(0,$plant);
        $this->dbExec("UPDATE `kolhoz_soil$suffix` SET cena=10, rating=2, level=1 WHERE id=?",[$soil]);
        $this->setUser('t_novice',['level'=>99,'money'=>$balance,'rating'=>0,'agronom'=>0,
            'soiler'.$suffix=>1,'last_soil'.$suffix=>$soil,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->dbExec("DELETE FROM `$table` WHERE id_user=2");
        $future=time()+100000;
        $this->dbExec("INSERT INTO `$table` (id_user,`id_plant$suffix`,`cultivator$suffix`,`soil$suffix`,time,`time_soil$suffix`) VALUES
            (2,?,'1','0',?,0),(2,?,'1','0',?,0),(2,0,'0','0',0,0),(2,?,'1','1',?,0)",[$plant,$future,$plant,$future,$plant,$future]);
        $this->loginAs('t_novice');
        $route=$cellar?'mycellar':'myfarm';
        return [$table,$suffix,$this->fieldSoilLink($cellar,'soil_all'.$suffix,$soil)];
    }

    public function testMixedPlacesChargedOnceAndCsrfRequired(): void
    {
        foreach ([false,true] as $cellar) {
            [$table,$suffix,$path]=$this->prepare($cellar);
            $before=$this->user('t_novice');
            self::assertSame(403,$this->get(preg_replace('/&t=.*/','',$path),false)['code']);
            self::assertSame($before['money'],$this->user('t_novice')['money']);
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame('180',test_amount($this->user('t_novice')['money']));
            self::assertSame(3,(int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE id_user=2 AND `soil$suffix`='1'"));
            self::assertSame(2,(int)$this->user('t_novice')['agronom']);
            $after=$this->user('t_novice');
            self::assertSame(409,$this->get($path,false)['code']);
            self::assertSame($after['money'],$this->user('t_novice')['money']);
            self::assertSame($after['rating'],$this->user('t_novice')['rating']);
        }
    }

    public function testInsufficientTotalDoesNotPartiallyApply(): void
    {
        foreach ([false,true] as $cellar) {
            [$table,$suffix,$path]=$this->prepare($cellar,'19.125');
            $rows=$this->soilRows("SELECT * FROM `$table` WHERE id_user=2 ORDER BY id");
            $before=$this->user('t_novice');
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame($rows,$this->soilRows("SELECT * FROM `$table` WHERE id_user=2 ORDER BY id"));
            self::assertSame($before['money'],$this->user('t_novice')['money']);
            self::assertSame($before['rating'],$this->user('t_novice')['rating']);
        }
    }

    public function testSqlFailureRollsBackChargeAndAllowsRetry(): void
    {
        foreach ([false,true] as $cellar) {
            [$table,$suffix,$path]=$this->prepare($cellar);
            $before=$this->user('t_novice');
            $rows=$this->soilRows("SELECT * FROM `$table` WHERE id_user=2 ORDER BY id");
            self::assertTrue(self::db()->query("CREATE TRIGGER eco04_soil_failure BEFORE UPDATE ON `$table` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'"));
            try {
                self::assertSame(500,$this->get($path,false)['code']);
                self::assertSame($rows,$this->soilRows("SELECT * FROM `$table` WHERE id_user=2 ORDER BY id"));
                self::assertSame($before['money'],$this->user('t_novice')['money']);
                self::assertSame($before['rating'],$this->user('t_novice')['rating']);
                self::assertSame($before['agronom'],$this->user('t_novice')['agronom']);
            } finally { self::db()->query('DROP TRIGGER IF EXISTS eco04_soil_failure'); }
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame('180',test_amount($this->user('t_novice')['money']));
        }
    }
}
