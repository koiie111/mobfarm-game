<?php

final class ArenaSchemaTest extends HttpTestCase
{
    protected function setUp(): void { self::resetDb(); }

    public function testHealingAndStatLinksCanEachBeUsedOnce(): void
    {
        $this->dbExec("DELETE FROM kolhoz_collective_gos WHERE active='1'");
        $this->dbExec("INSERT INTO kolhoz_collective_gos (time,id_plant,active) VALUES (2000000000,5,'1')");
        $this->setUser('t_mid', ['level'=>35, 'tachka'=>5, 'time_tachka'=>2000000000,
            'hp_time'=>2000000000, 'arena2'=>50, 'arena2max'=>100, 'money'=>50000, 'rubies'=>10000]);
        $this->loginAs('t_mid');
        foreach (['hp1', 'hp_all', 'LinkGetOkArena1'] as $action) {
            $body = $this->get('?arena')['body'];
            $page = $this->decodedLinks($body);
            self::assertSame(1, preg_match('~href="(\?arena&'.$action.'&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~', $page, $link), $action);
            $before = $this->user('t_mid');
            $this->get($link[1]);
            $after = $this->user('t_mid');
            $column = $action === 'hp1' ? 'money' : 'rubies';
            self::assertLessThan((float)$before[$column], (float)$after[$column]);
            self::assertSame(409, $this->get($link[1], false)['code']);
            self::assertSame($after[$column], $this->user('t_mid')[$column]);
        }
    }

    public function testExistingRegenerationCanStoreItsTimer(): void
    {
        $this->setUser('t_mid', ['arena2' => '10', 'arena2max' => '100', 'arena2time' => '2000000000']);
        $this->loginAs('t_mid');
        $page = $this->get('?arena');
        self::assertSame(200, $page['code']);
        self::assertSame('11', (string)$this->user('t_mid')['arena2']);
        self::assertGreaterThan(time(), (int)$this->dbValue('SELECT hp_time FROM kolhoz_user WHERE id=3'));
    }

    public function testMissingPlantShowsUnavailableStateAndRules(): void
    {
        $this->dbExec("DELETE FROM kolhoz_collective_gos WHERE active='1'");
        $this->dbExec("INSERT INTO kolhoz_collective_gos (time,id_plant,active) VALUES (2000000000,999999,'1')");
        $this->setUser('t_mid', ['tachka' => '999999', 'time_tachka' => '2000000000']);
        $this->loginAs('t_mid');
        $body = $this->get('?arena&rulesArena')['body'];
        self::assertStringContainsString('Растение для арены пока недоступно', $body);
        self::assertStringContainsString('Одно растение = 1 минута доступа к панели боя', $body);
        self::assertStringContainsString('?arena&amp;rulesArena', $body);
        self::assertStringNotContainsString('images/plants/.png', $body);
        self::assertStringNotContainsString('?bbp', $body);
        self::assertStringNotContainsString('Смена растения:', $body);
        self::assertStringNotContainsString('Выращивайте  на грядках', $body);
    }

    public function testAvailablePlantIsEscapedAndRetainsPurchaseAndRules(): void
    {
        $this->dbExec("DELETE FROM kolhoz_collective_gos WHERE active='1'");
        $this->dbExec("INSERT INTO kolhoz_collective_gos (time,id_plant,active) VALUES (2000000000,5,'1')");
        $this->dbExec('UPDATE kolhoz_plant SET name=? WHERE id=5', ['Тест <растение>']);
        $this->loginAs('t_mid');
        $body = $this->get('?arena&rulesArena')['body'];
        self::assertStringContainsString('Выращивайте Тест &lt;растение&gt; на грядках', $body);
        self::assertStringContainsString('Для боя нужны Тест &lt;растение&gt;', $body);
        self::assertStringContainsString('images/plants/5.png', $body);
        self::assertStringContainsString('?bbp', $body);
        self::assertStringContainsString('Смена растения:', $body);
        self::assertStringNotContainsString('Тест <растение>', $body);
    }

    public function testBattleMessageIsSavedAndRendered(): void
    {
        $this->setUser('t_mid', ['arena2' => '10', 'arena2max' => '100', 'arena2time' => '2000000000']);
        $this->setUser('t_rich', ['arena2' => '10', 'arena2max' => '100', 'arena2time' => '2000000000']);
        $this->dbExec("INSERT INTO arena (lider,oponent,status,min_lvl,max_lvl,id_lider,arena1,arena2,arena3,arena4,arena5,hp,timer) VALUES ('t_mid','t_rich','off',0,0,3,0,0,0,0,0,0,'2000000000')");
        $this->dbExec("INSERT INTO tmp_arena (usr,oponent,step,id_user,protect,time,losetime,attack) VALUES ('t_mid','t_rich','not',3,'','','',''),('t_rich','t_mid','not',4,'','','','')");
        $this->dbExec("INSERT INTO msg_arena (usr,oponent,msg,time) VALUES ('t_rich','t_mid','Тест 🌱',2000000000)");
        $this->loginAs('t_mid');
        $page = $this->get('?go_boy');
        self::assertSame(200, $page['code']);
        self::assertStringContainsString('Тест 🌱', $page['body']);
    }

    public function testJoinBattleWithStrictRequiredFields(): void
    {
        $this->setUser('t_rich', ['level'=>25, 'arena2'=>10]);
        // Те же поля и значения, что использует обработчик создания боя.
        $this->dbExec("INSERT INTO arena SET lider='t_mid', id_lider=3, oponent='not', min_lvl=1, max_lvl=20, arena1=10, arena2=10, arena3=0, arena4=0, arena5=0, hp=100, status='on', timer=?", [time()+600]);
        $arenaId = (int)self::db()->insert_id;
        $this->dbExec("INSERT INTO tmp_arena SET usr='t_mid', oponent='not', `time`='0', losetime='0', step='not', protect='', attack=''");
        $leader = self::db()->query("SELECT id_user,`time`,losetime,protect,attack FROM tmp_arena WHERE usr='t_mid'")->fetch_assoc();
        self::assertNotNull($leader);
        self::assertSame('0', (string)$leader['id_user']);
        self::assertSame('0', $leader['time']);
        self::assertSame('0', $leader['losetime']);
        self::assertSame('', $leader['protect']);
        self::assertSame('', $leader['attack']);

        $this->loginAs('t_rich');
        $this->get('?battle&id=' . $arenaId . '&t=' . $this->csrfToken());
        $joined = self::db()->query("SELECT id_user,oponent,`time`,losetime,protect,attack FROM tmp_arena WHERE usr='t_rich'")->fetch_assoc();
        self::assertNotNull($joined);
        self::assertSame('4', (string)$joined['id_user']);
        self::assertSame('t_mid', $joined['oponent']);
        foreach (['time','losetime','protect','attack'] as $field) self::assertSame('', $joined[$field]);
        $history = self::db()->query("SELECT msg,`user`,who FROM arena_h WHERE `user`='t_rich'")->fetch_assoc();
        self::assertNotNull($history);
        self::assertSame('0', (string)$history['msg']);
        self::assertSame('t_mid', $history['who']);
        self::assertSame('t_rich', (string)$this->dbValue('SELECT oponent FROM arena WHERE id=' . $arenaId));
    }
}
