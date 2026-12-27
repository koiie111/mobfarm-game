<?php
final class WaterNonceReplayTest extends HttpTestCase
{
    private function prepare(bool $single): string
    {
        self::resetDb(); $this->newSession();
        $this->setUser('t_novice',['level'=>99,'rating'=>0,'irregate_f'=>1,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user=2');
        $fish=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_fish');
        for ($i=0;$i<4;$i++) $this->dbExec("INSERT INTO kolhoz_ground_f (id_user,id_plant,cultivator,soil,time,time_water) VALUES (2,?,'1','1',?,0)",[$fish,time()+100000]);
        $this->loginAs('t_novice');
        $body=$this->get('?f_myfarm',false)['body'];
        preg_match('~href=[\'"](\?f_myfarm&'.($single?'water=[0-9]+':'water_all').'&t=[a-f0-9]{64}(?:&once=[a-f0-9]{64})?)[\'"]~',$body,$m);
        self::assertNotEmpty($m); return $m[1];
    }
    private function rows(): array
    {
        return self::db()->query('SELECT * FROM kolhoz_ground_f WHERE id_user=2 ORDER BY id')->fetch_all(MYSQLI_ASSOC);
    }
    public function testMissingNonceCannotWaterOrRefill(): void
    {
        foreach ([false,true] as $single) {
            $path=$this->prepare($single);
            $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user=2 ORDER BY id DESC LIMIT 3');
            $rows=$this->rows(); $user=$this->user('t_novice');
            self::assertSame(409,$this->get(preg_replace('/&once=[a-f0-9]{64}/','',$path),false)['code']);
            self::assertSame($rows,$this->rows());
            self::assertSame($user['rating'],$this->user('t_novice')['rating']);
        }
    }
    public function testReplayAndNewCycle(): void
    {
        foreach ([false,true] as $single) {
            $path=$this->prepare($single);
            self::assertStringContainsString('&once=',$path);
            self::assertSame(403,$this->get(preg_replace('/&t=[a-f0-9]{64}/','',$path),false)['code']);
            self::assertSame(400,$this->get($path.'&soil_all',false)['code']);
            // Чужой домен не должен принимать nonce и добирать полки.
            $this->dbExec('DELETE FROM kolhoz_polka2 WHERE id_user=2');
            $cellar=str_replace(['?f_myfarm&','&water=','&water_all&'],['?mycellar&','&water2=','&water_all2&'],$path);
            self::assertSame(409,$this->get($cellar,false)['code']);
            self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=2'));
            self::assertSame(200,$this->get($path,false)['code']);
            self::assertSame($single?1:4,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=2 AND time_water>0'));
            $this->dbExec('UPDATE kolhoz_ground_f SET time_water=0,time=? WHERE id_user=2',[time()+100000]);
            $rows=$this->rows(); $user=$this->user('t_novice');
            self::assertSame(409,$this->get($path,false)['code']);
            self::assertSame($rows,$this->rows());
            self::assertSame($user['rating'],$this->user('t_novice')['rating']);
            $body=$this->get('?f_myfarm',false)['body'];
            preg_match('~href=[\'"](\?f_myfarm&'.($single?'water=[0-9]+':'water_all').'&t=[a-f0-9]{64}&once=[a-f0-9]{64})[\'"]~',$body,$m);
            self::assertNotEmpty($m);
            self::assertSame(200,$this->get($m[1],false)['code']);
            $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user=2');
            self::assertSame(409,$this->get($path,false)['code']);
            self::assertSame([],$this->rows());
        }
    }
}
