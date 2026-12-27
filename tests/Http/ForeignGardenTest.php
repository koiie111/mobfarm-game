<?php

final class ForeignGardenTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->setUser('t_admin',['gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->setUser('t_rich',['nick'=>'Чужой <садовод>']);
        $this->dbExec('DELETE FROM kolhoz_treeground WHERE id_user IN (1,3,4)');
        $this->dbExec("UPDATE kolhoz_tree SET name='Чужая <яблоня>' WHERE id=1");
        $this->dbExec("UPDATE kolhoz_tree SET name='Личное дерево' WHERE id=2");
        $this->dbExec("INSERT INTO kolhoz_treeground (id_user,id_pet,level,time,time_money2,last_rf) VALUES (4,1,1,0,0,0),(4,999999,1,0,0,0),(4,0,1,0,0,0),(3,2,1,0,0,0)");
        $this->loginAs('t_mid');
    }

    public function testForeignFarmLinksToOwnersReadOnlyGarden(): void
    {
        $farm=$this->get('?user=4&farm',false);
        self::assertSame(200,$farm['code']);
        self::assertMatchesRegularExpression("~src='images/icons/tree\\.png'> <a href='\\?ug=4'>Сады</a>~",$farm['body']);
        $before=self::db()->query('SELECT id,id_pet,level,time,time_money2,last_rf FROM kolhoz_treeground WHERE id_user=4 ORDER BY id')->fetch_all(MYSQLI_ASSOC);
        $garden=$this->get('?ug=4',false);
        self::assertSame(200,$garden['code']);
        self::assertStringContainsString('?user=4',$garden['body']);
        self::assertStringContainsString('Чужой &lt;садовод&gt;',$garden['body']);
        self::assertStringContainsString('Чужая &lt;яблоня&gt;',$garden['body']);
        self::assertStringContainsString('images/trees/1.png',$garden['body']);
        self::assertStringContainsString('Неизвестное дерево',$garden['body']);
        self::assertStringContainsString('Пустое место',$garden['body']);
        self::assertStringNotContainsString('Личное дерево',$garden['body']);
        self::assertSame($before,self::db()->query('SELECT id,id_pet,level,time,time_money2,last_rf FROM kolhoz_treeground WHERE id_user=4 ORDER BY id')->fetch_all(MYSQLI_ASSOC));
    }

    public function testAbsentOrTooYoungOwnerReturns404(): void
    {
        foreach (['?ug=2','?ug=999999','?ug=invalid'] as $path) self::assertSame(404,$this->get($path,false)['code'],$path);
    }

    public function testAdminDeleteParameterCannotMutateGarden(): void
    {
        $id=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_treeground WHERE id_user=4');
        $this->newSession(); $this->loginAs('t_admin');
        self::assertSame(200,$this->get('?ug=4&del='.$id,false)['code']);
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_treeground WHERE id=? AND id_user=4',[$id]));
    }
}
