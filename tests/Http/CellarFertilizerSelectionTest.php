<?php
require_once __DIR__.'/../Support/FieldSoilLinks.php';

final class CellarFertilizerSelectionTest extends HttpTestCase
{
    use FieldSoilLinks;
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>99, 'money'=>100000, 'soiler2'=>1, 'last_soil'=>0, 'last_soil2'=>0,
            'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_mid');
    }

    public function testSelectionAndBulkFertilizerUseCellarSetting(): void
    {
        $soil=self::db()->query('SELECT id,cena FROM kolhoz_soil2 WHERE level<=99 AND cena>0 ORDER BY id LIMIT 1')->fetch_assoc();
        $recipe=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_plant2');
        self::assertNotEmpty($soil);
        self::assertGreaterThan(0, $recipe);
        $this->dbExec("UPDATE kolhoz_polka2 SET id_plant2=?,soil2='0',time_soil2=0,time=? WHERE id_user=3 AND id IN (1,2)", [$recipe,time()+86400]);
        $this->dbExec('UPDATE kolhoz_polka2 SET id_plant2=0 WHERE id_user=3 AND id NOT IN (1,2)');
        $before=self::db()->query('SELECT id,time,soil2 FROM kolhoz_polka2 WHERE id_user=3 ORDER BY id')->fetch_all(MYSQLI_ASSOC);
        $token=$this->csrfToken();
        self::assertSame(403, $this->get('?mycellar&change_soil2&select='.$soil['id'], false)['code']);
        self::assertSame('0',(string)$this->user('t_mid')['last_soil2']);
        $this->get($this->fieldSoilLink(true,'change_soil2',(int)$soil['id']),false);
        self::assertSame('0',(string)$this->user('t_mid')['last_soil']);
        self::assertSame((string)$soil['id'],(string)$this->user('t_mid')['last_soil2']);
        self::assertSame(403, $this->get('?mycellar&soil_all2', false)['code']);
        self::assertSame($before,self::db()->query('SELECT id,time,soil2 FROM kolhoz_polka2 WHERE id_user=3 ORDER BY id')->fetch_all(MYSQLI_ASSOC));
        $beforeRating=(float)$this->user('t_mid')['rating'];
        $this->get($this->fieldSoilLink(true,'soil_all2',(int)$soil['id']),false);
        $after=self::db()->query('SELECT id,time,soil2 FROM kolhoz_polka2 WHERE id_user=3 ORDER BY id')->fetch_all(MYSQLI_ASSOC);
        self::assertSame('1',$after[0]['soil2']);
        self::assertSame('1',$after[1]['soil2']);
        self::assertSame($before[2],$after[2]);
        self::assertGreaterThan($beforeRating,(float)$this->user('t_mid')['rating']);
        self::assertSame(100000-2*(int)$soil['cena'],(int)$this->user('t_mid')['money']);
    }

    public function testRemovedLastFertilizerOpensSelectionWithoutChangingShelf(): void
    {
        $recipe=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_plant2');
        $this->setUser('t_mid', ['last_soil2'=>999999]);
        $this->dbExec("UPDATE kolhoz_polka2 SET id_plant2=?,soil2='0',time_soil2=0,time=? WHERE id=1 AND id_user=3", [$recipe,time()+86400]);
        $before=self::db()->query('SELECT * FROM kolhoz_polka2 WHERE id=1')->fetch_assoc();
        $response=$this->get('?mycellar&soil_all2&t='.$this->csrfToken(), false);
        self::assertSame(200,$response['code']);
        self::assertStringContainsString('Выбери Удобрение',$response['body']);
        self::assertSame($before,self::db()->query('SELECT * FROM kolhoz_polka2 WHERE id=1')->fetch_assoc());
    }

    public function testMixedRecipesChargeOnlyKnownAndLeaveUnknownUntouched(): void
    {
        $soil=self::db()->query('SELECT id,cena FROM kolhoz_soil2 WHERE level<=99 AND cena>0 ORDER BY id LIMIT 1')->fetch_assoc();
        $recipe=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_plant2');
        $this->setUser('t_mid', ['last_soil2'=>$soil['id']]);
        $this->dbExec("UPDATE kolhoz_polka2 SET id_plant2=?,soil2='0',time_soil2=0,time=? WHERE id=1 AND id_user=3", [$recipe,time()+86400]);
        $this->dbExec("UPDATE kolhoz_polka2 SET id_plant2=999999,soil2='0',time_soil2=0,time=? WHERE id=2 AND id_user=3", [time()+86400]);
        $unknown=self::db()->query('SELECT * FROM kolhoz_polka2 WHERE id=2')->fetch_assoc();
        $token=$this->csrfToken();
        self::assertSame(403,$this->get('?mycellar&soil2=2&select='.$soil['id'], false)['code']);
        self::assertSame(409,$this->get('?mycellar&soil2=2&select='.$soil['id'].'&t='.$token,false)['code']);
        self::assertSame($unknown,self::db()->query('SELECT * FROM kolhoz_polka2 WHERE id=2')->fetch_assoc());
        self::assertSame(100000,(int)$this->user('t_mid')['money']);
        $this->get($this->fieldSoilLink(true,'soil_all2',(int)$soil['id']),false);
        self::assertSame('1',(string)$this->dbValue('SELECT soil2 FROM kolhoz_polka2 WHERE id=1'));
        self::assertSame($unknown,self::db()->query('SELECT * FROM kolhoz_polka2 WHERE id=2')->fetch_assoc());
        self::assertSame(100000-(int)$soil['cena'],(int)$this->user('t_mid')['money']);
    }
}
