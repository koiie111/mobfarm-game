<?php

final class PasekaSchemaTest extends HttpTestCase
{
    public function testOwnedHiveIsCreatedForActivePaseka(): void
    {
        self::assertSame(1, (int)$this->dbValue("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='paseka_time'"));
        $this->setUser('t_mid', ['paseka_time' => '2000000000']);
        $this->loginAs('t_mid');
        $page = $this->get('?paseka');
        self::assertSame(200, $page['code']);
        self::assertSame(1, (int)$this->dbValue("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_paseka_belts'"));
        self::assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_paseka_belts WHERE id_user=3'));
    }

    public function testMissingHoneySaleDoesNotChangeBalances(): void
    {
        self::assertSame(1, (int)$this->dbValue("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='paseka_time'"));
        $this->setUser('t_mid', ['paseka_time' => '2000000000', 'med' => '10']);
        $this->loginAs('t_mid');
        $before = $this->user('t_mid');
        $page = $this->get('?paseka&processing=1&t=' . $this->csrfToken());
        self::assertSame(200, $page['code']);
        self::assertStringContainsString('Продажа мёда пока недоступна', $page['body']);
        $after = $this->user('t_mid');
        foreach (['med','zkl','euro','rubies'] as $field) self::assertSame($before[$field], $after[$field], $field);
    }
    public function testExistingProductionPriceAndTimerArePreserved(): void
    {
        $this->setUser('t_mid', ['paseka_time' => '2000000000', 'rubies' => '500']);
        $this->loginAs('t_mid');
        $page=$this->get('?paseka');
        $id = (int)$this->dbValue('SELECT id FROM kolhoz_paseka_belts WHERE id_user=3 ORDER BY id LIMIT 1');
        self::assertGreaterThan(0, $id);
        preg_match('~href=[\'"](\?paseka&product='.$id.'&once=[a-f0-9]{64}&t=[a-f0-9]{64})[\'"]~',$page['body'],$match);
        self::assertNotEmpty($match);
        $this->get($match[1]);
        self::assertSame('300', (string)$this->user('t_mid')['rubies']);
        self::assertSame(1, (int)$this->dbValue('SELECT product FROM kolhoz_paseka_belts WHERE id=?', [$id]));
        self::assertSame(86400, (int)$this->dbValue('SELECT end_time-start_time FROM kolhoz_paseka_belts WHERE id=?', [$id]));
    }

    public function testStandaloneWorkshopStillRenders(): void
    {
        $this->loginAs('t_mid');
        $page = $this->get('?processing');
        self::assertSame(200, $page['code']);
        self::assertStringContainsString('Мастерская', $page['body']);
    }
}
