<?php

// SEC-08.03.03.03.01: чужие загоны и деревья недоступны по id.
final class IdorPetTreeTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->dbExec('UPDATE kolhoz_user SET level = 99, money = 10000000 WHERE id = 3');
    }

    public function testForeignPetgroundRemainsUnchanged(): void
    {
        $other = (int)$this->user('t_rich')['id'];
        $this->dbExec('INSERT INTO kolhoz_petground (id_user, id_pet, level, time_money2) VALUES (?, 1, 1, 14400)', [$other]);
        $occupied = (int)self::db()->insert_id;
        $this->dbExec('INSERT INTO kolhoz_petground (id_user, id_pet) VALUES (?, 0)', [$other]);
        $empty = (int)self::db()->insert_id;
        $token = '&t=' . $this->csrfToken();

        foreach (["level=$occupied", "level_all=$occupied", "money=$occupied", "food=$occupied&select=1", "sell=$occupied&ok", "buy=$empty&select=1&ok"] as $action) {
            $this->get("?mypetfarm&$action$token");
        }

        $this->assertSame(1, (int)$this->dbValue('SELECT id_pet FROM kolhoz_petground WHERE id = ?', [$occupied]));
        $this->assertSame(1, (int)$this->dbValue('SELECT level FROM kolhoz_petground WHERE id = ?', [$occupied]));
        $this->assertSame(14400, (int)$this->dbValue('SELECT time_money2 FROM kolhoz_petground WHERE id = ?', [$occupied]));
        $this->assertSame(0, (int)$this->dbValue('SELECT id_pet FROM kolhoz_petground WHERE id = ?', [$empty]));
    }

    public function testForeignTreegroundRemainsUnchanged(): void
    {
        $other = (int)$this->user('t_rich')['id'];
        $this->dbExec('INSERT INTO kolhoz_treeground (id_user, id_pet, level, time_money2) VALUES (?, 1, 1, 14400)', [$other]);
        $occupied = (int)self::db()->insert_id;
        $this->dbExec('INSERT INTO kolhoz_treeground (id_user, id_pet) VALUES (?, 0)', [$other]);
        $empty = (int)self::db()->insert_id;
        $token = '&t=' . $this->csrfToken();

        foreach (["level=$occupied", "level_all=$occupied", "money=$occupied", "food=$occupied&select=1", "sell=$occupied&ok", "buy=$empty&select=1&ok"] as $action) {
            $this->get("?mytreefarm&$action$token");
        }

        $this->assertSame(1, (int)$this->dbValue('SELECT id_pet FROM kolhoz_treeground WHERE id = ?', [$occupied]));
        $this->assertSame(1, (int)$this->dbValue('SELECT level FROM kolhoz_treeground WHERE id = ?', [$occupied]));
        $this->assertSame(14400, (int)$this->dbValue('SELECT time_money2 FROM kolhoz_treeground WHERE id = ?', [$occupied]));
        $this->assertSame(0, (int)$this->dbValue('SELECT id_pet FROM kolhoz_treeground WHERE id = ?', [$empty]));
    }

    public function testMassActionsStayWithinCurrentPlayersGrounds(): void
    {
        $other = (int)$this->user('t_rich')['id'];
        $token = '&t=' . $this->csrfToken();
        $this->dbExec('INSERT INTO kolhoz_petground (id_user, id_pet) VALUES (?, 1)', [$other]);
        $pet = (int)self::db()->insert_id;
        $this->dbExec('INSERT INTO kolhoz_petground (id_user, id_pet) VALUES (?, 0)', [$other]);
        $emptyPet = (int)self::db()->insert_id;
        $this->dbExec('INSERT INTO kolhoz_treeground (id_user, id_pet) VALUES (?, 1)', [$other]);
        $tree = (int)self::db()->insert_id;
        $this->dbExec('INSERT INTO kolhoz_treeground (id_user, id_pet) VALUES (?, 0)', [$other]);
        $emptyTree = (int)self::db()->insert_id;

        foreach (['mypetfarm'=>'sell_all','mytreefarm'=>'sell_all_t'] as $route=>$key) {
            $page=html_entity_decode($this->get('?'.$route.'&'.$key,false)['body'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            preg_match("~href=['\"](\\?".$route."&".$key."&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
            self::assertNotEmpty($match);
            $this->get($match[1]);
        }
        foreach (['mypetfarm'=>'buy_all','mytreefarm'=>'buy_tree_all'] as $route=>$key) {
            $page=html_entity_decode($this->get('?'.$route.'&'.$key.'&select=1',false)['body'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            preg_match("~href=['\"](\\?".$route."&".$key."&select=1&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
            self::assertNotEmpty($match);
            $this->get($match[1]);
        }

        $this->assertSame(1, (int)$this->dbValue('SELECT id_pet FROM kolhoz_petground WHERE id = ?', [$pet]));
        $this->assertSame(0, (int)$this->dbValue('SELECT id_pet FROM kolhoz_petground WHERE id = ?', [$emptyPet]));
        $this->assertSame(1, (int)$this->dbValue('SELECT id_pet FROM kolhoz_treeground WHERE id = ?', [$tree]));
        $this->assertSame(0, (int)$this->dbValue('SELECT id_pet FROM kolhoz_treeground WHERE id = ?', [$emptyTree]));
    }
}
