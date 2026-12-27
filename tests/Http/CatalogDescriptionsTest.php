<?php
require_once __DIR__.'/../Support/ManualFoodLinks.php';

final class CatalogDescriptionsTest extends HttpTestCase
{
    use ManualFoodLinks;

    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice', ['level'=>40,'money'=>200000,'rating'=>0,'gardener'=>0,'workman'=>0,'fooder'=>0,'fooder2'=>0,'time_drakon'=>0,'time_shmel'=>0,'scarecrow_time'=>0,'vetriak_time'=>0,'expdouble'=>date('D',time()+3*86400)]);
        $this->loginAs('t_novice');
    }

    public function testApricotCostsOneHundredThousandAndCanBeBought(): void
    {
        self::assertSame('100000', (string)$this->dbValue('SELECT cena FROM kolhoz_tree WHERE id=1'));
        $this->dbExec('INSERT INTO kolhoz_treeground (id_user,id_pet,level,time,last_rf) VALUES (2,0,1,0,?)', [time()]);
        $ground = (int)self::db()->insert_id;
        $page=$this->decodedLinks($this->get('?mytreefarm&buy='.$ground.'&select=1',false)['body']);
        preg_match("~href=['\"](\\?mytreefarm&buy=".$ground."&select=1&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        $this->get($match[1]);
        self::assertSame('100000', (string)$this->user('t_novice')['money']);
        self::assertSame(1, (int)$this->dbValue('SELECT id_pet FROM kolhoz_treeground WHERE id=?', [$ground]));
    }

    public function testNectarineGivesEightyThousandExperienceWithoutBonuses(): void
    {
        self::assertSame('80000', (string)$this->dbValue('SELECT rating FROM kolhoz_tree WHERE id=8'));
        $this->dbExec('INSERT INTO kolhoz_treeground (id_user,id_pet,level,time,last_rf) VALUES (2,8,1,0,?)', [time()]);
        $ground = (int)self::db()->insert_id;
        $this->dbExec('INSERT INTO kolhoz_warehouse (id_user,id_plant,`count`,arena) VALUES (2,1,3,\'0\')');
        $warehouse = (int)self::db()->insert_id;
        $this->get($this->foodLink('mytreefarm', $ground, $warehouse));
        self::assertSame('80000', (string)$this->user('t_novice')['rating']);
    }

    public function testLevelTwentyGreenhouseAddsFourHundredPercentToJars(): void
    {
        $this->newSession();
        $this->setUser('t_mid', ['gardener'=>0,'workman'=>0,'harvester2'=>0,'time_yastreb'=>0]);
        $this->loginAs('t_mid');
        $this->dbExec('UPDATE kolhoz_collective SET greenhouse=20 WHERE id=1');
        $recipe = (int)$this->dbValue('SELECT MIN(id) FROM kolhoz_plant2');
        $this->dbExec('UPDATE kolhoz_plant2 SET `count`=2 WHERE id=?', [$recipe]);
        $this->dbExec('UPDATE kolhoz_polka2 SET id_plant2=?,time=0 WHERE id=1 AND id_user=3', [$recipe]);
        $this->dbExec('DELETE FROM kolhoz_market WHERE id_user=3 AND id_plant2=?', [$recipe]);
        $page=$this->get('?mycellar',false)['body'];
        preg_match("~href=['\"](\\?mycellar&harvest2=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        $this->get($match[1]);
        self::assertSame(10, (int)$this->dbValue('SELECT `count` FROM kolhoz_market WHERE id_user=3 AND id_plant2=?', [$recipe]));
    }
    public function testPondTechniqueDescriptionsMatchExistingEffects(): void
    {
        $cleaner=$this->get('?shop=f_cultivator')['body'];
        self::assertStringContainsString('560%', $cleaner);
        self::assertStringNotContainsString('за запуск и кормление рыбы', $cleaner);
        $incubator=$this->get('?shop=f_seeder')['body'];
        self::assertStringContainsString('скидка составляет 50%', $incubator);
        self::assertStringContainsString('280%', $incubator);
        self::assertStringNotContainsString('сокращает время откорма', $incubator);
    }

}
