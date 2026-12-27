<?php

use PHPUnit\Framework\Attributes\DataProvider;

final class PondDoubleExperienceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_mid');
        $this->setUser('t_mid',['level'=>40,'money'=>100000,'rating'=>0,'gardener'=>0,'trofim'=>0,'workman'=>0,
            'cultivator_f'=>1,'seeder_f'=>1,'irregate_f'=>1,'soiler_f'=>1,'last_plant_f'=>1,'last_soil_f'=>1,
            'hydropinics_time'=>0,'scarecrow_time'=>0,'vetriak_time'=>0,'time_shmel'=>0,'time_drakon'=>0]);
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user=3');
    }

    public static function actions(): array
    {
        $out=[];
        foreach (['cultivator','seat','soil','water'] as $action)
            foreach ([false,true] as $all) $out[$action.($all?'_all':'')]=[$action,$all];
        return $out;
    }

    private function act(string $action,bool $all,bool $double): float
    {
        $this->setUser('t_mid',['rating'=>0,'money'=>100000,'expdouble'=>date('D',time()+($double?0:3*86400))]);
        $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user=3');
        $plant=in_array($action,['soil','water'],true)?1:0;
        $cultivated=$action==='cultivator'?'0':'1';
        $soil=$action==='water'?'1':'0';
        $this->dbExec("INSERT INTO kolhoz_ground_f (id_user,id_plant,cultivator,soil,time_water,time_soil,time) VALUES (3,?,?,?,?,0,?),(3,0,'1','0',0,0,0),(3,0,'1','0',0,0,0),(3,0,'1','0',0,0,0)", [$plant,$cultivated,$soil,0,$plant?time()+50000:0]);
        // Другие пустые пруды не должны участвовать в массовом запуске.
        if ($action==='seat') $this->dbExec("UPDATE kolhoz_ground_f SET cultivator='0',time=? WHERE id_user=3 AND id_plant=0 ORDER BY id DESC LIMIT 3",[time()+50000]);
        $id=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_ground_f WHERE id_user=3');
        $path='?f_myfarm&'.$action.($all?'_all':'='.$id);
        if (!$all && $action==='seat') $path.='&select=1';
        if (!$all && $action==='soil') $path.='&select=1';
        $page=$this->get('?f_myfarm',false)['body'];
        preg_match("~href=['\"](".preg_quote($path,'~')."&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$link);
        self::assertNotEmpty($link, $path);
        self::assertSame(200,$this->get($link[1],false)['code']);
        $row=self::db()->query("SELECT id_plant,cultivator,soil,time_water FROM kolhoz_ground_f WHERE id=$id")->fetch_assoc();
        if ($action==='cultivator') self::assertSame('1',$row['cultivator']);
        if ($action==='seat') self::assertSame('1',$row['id_plant']);
        if ($action==='soil') self::assertSame('1',$row['soil']);
        if ($action==='water') self::assertGreaterThan(time(),(int)$row['time_water']);
        return (float)$this->user('t_mid')['rating'];
    }

    public function testPondSoilKeepsBaseAlongsideHydroponics(): void
    {
        $this->dbExec('UPDATE kolhoz_korm SET rating=100 WHERE id=1');
        $this->setUser('t_mid', ['hydropinics_time'=>time()+3600, 'hydropinics_type'=>300]);
        self::assertEqualsWithDelta(820, $this->act('soil', false, true), 0.001);
    }

    public function testPondWaterUsesUniversalBonuses(): void
    {
        $this->setUser('t_mid', ['scarecrow_time'=>time()+3600, 'vetriak_time'=>time()+3600, 'time_drakon'=>time()+3600]);
        self::assertEqualsWithDelta(81, $this->act('water', false, true), 0.001);
    }

    #[DataProvider('actions')]
    public function testDoubleDayDoublesExistingAward(string $action,bool $all): void
    {
        $normal=$this->act($action,$all,false);
        $double=$this->act($action,$all,true);
        self::assertGreaterThan(0,$normal);
        self::assertEqualsWithDelta(2*$normal,$double,0.0001);
    }
}
