<?php

final class QuestSchemaTest extends HttpTestCase
{
    public function testEmptyCatalogIsVisibleAndForgedRewardDoesNothing(): void
    {
        $this->loginAs('t_mid');
        $before = (string)$this->user('t_mid')['rubies'];
        $page = $this->get('?quest');
        self::assertSame(200, $page['code']);
        self::assertSame(1, (int)$this->dbValue("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='zadaniy'"));
        self::assertStringContainsString('Список пуст', $page['body']);
        self::assertStringNotContainsString('Текущее задание', $page['body']);
        self::assertSame(400, $this->get('?quest&gotovo&t=' . $this->csrfToken(), false)['code']);
        self::assertSame($before, (string)$this->user('t_mid')['rubies']);
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM zadaniy'));
    }

    public function testSelectedExistingTaskStillAppears(): void
    {
        $this->dbExec('INSERT INTO zadaniy (id_plant,level,count,priz) VALUES (5,1,2,1)');
        $this->setUser('t_mid', ['last_zadanie' => '5']);
        $this->loginAs('t_mid');
        self::assertStringContainsString('Текущее задание', $this->get('?quest')['body']);
    }

    public function testUnknownOriginCannotClaimReward(): void
    {
        $this->dbExec('INSERT INTO zadaniy (id_plant,level,count,priz) VALUES (5,1,2,1)');
        $this->dbExec("INSERT INTO kolhoz_warehouse (id_user,id_plant,count,arena,shop) VALUES (3,5,100,'0',0)");
        $this->setUser('t_mid', ['last_zadanie' => '5', 'gardener' => '0']);
        $this->loginAs('t_mid');
        $page=$this->get('?quest', false)['body'];
        preg_match("~href='(\\?quest&gotovo_all&quest_plant=5&once=[a-f0-9]{64}&t=[a-f0-9]{64})'~", $page, $match);
        self::assertNotEmpty($match);
        $this->dbExec('UPDATE kolhoz_warehouse SET shop=NULL WHERE id_user=3 AND id_plant=5');
        $before = (string)$this->user('t_mid')['rubies'];
        $this->get($match[1]);
        self::assertSame($before, (string)$this->user('t_mid')['rubies']);
        self::assertSame(100, (int)$this->dbValue('SELECT count FROM kolhoz_warehouse WHERE id_user=3 AND id_plant=5'));
    }

    public function testLegacyWarehouseOriginRemainsUnknown(): void
    {
        $this->dbExec("INSERT INTO kolhoz_warehouse (id_user,id_plant,count,arena) VALUES (3,5,10,'0')");
        $this->loginAs('t_mid');
        self::assertGreaterThan(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user=3'));
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user=3 AND shop IS NOT NULL'));
    }
}
