<?php

final class PlantAvailabilityTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
    }

    public function testRetiredCropRemainsOnBedButCannotBeSelectedOrReplanted(): void
    {
        $uid = (int)$this->user('t_mid')['id'];
        $this->setUser('t_mid', ['level'=>200, 'seeder'=>1, 'last_plant'=>306, 'gardener'=>0]);
        $this->dbExec('UPDATE kolhoz_plant SET level=1 WHERE id IN (306,298)');
        $this->dbExec('DELETE FROM kolhoz_ground WHERE id_user=?', [$uid]);
        $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,time) VALUES (?,306,'1',?), (?,0,'1',0)", [$uid,time()+3600,$uid]);
        $free = (int)$this->dbValue('SELECT id FROM kolhoz_ground WHERE id_user=? AND id_plant=0', [$uid]);
        $this->loginAs('t_mid');
        $farm = $this->get('?myfarm');
        self::assertStringContainsString('images/plants/306.png', $farm['body']);
        self::assertStringNotContainsString('select=306', $farm['body']);
        foreach (['change_plant','seat='.$free,'seat_all'] as $action) {
            $page = $this->get('?myfarm&'.$action);
            self::assertSame(200, $page['code'], $action);
            self::assertStringContainsString('images/plants/298.png', $page['body'], $action);
            self::assertStringNotContainsString('images/plants/306.png', $page['body'], $action);
            preg_match("~href=['\"](\?myfarm&".preg_quote($action,'~')."&select=298&[^'\"]+)~", $page['body'], $match);
            self::assertNotEmpty($match, $action);
            $this->get(str_replace('select=298', 'select=303', $match[1]), false);
            self::assertSame(306, (int)$this->user('t_mid')['last_plant']);
            self::assertSame(0, (int)$this->dbValue('SELECT id_plant FROM kolhoz_ground WHERE id=?', [$free]));
        }
    }
}
