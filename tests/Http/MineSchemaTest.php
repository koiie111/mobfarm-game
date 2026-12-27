<?php

final class MineSchemaTest extends HttpTestCase
{
    public function testEmptyCatalogDoesNotChargeOrCreateMine(): void
    {
        $this->dbExec('INSERT INTO kolhoz_mine (id_user) VALUES (?)', [3]);
        $this->loginAs('t_mid');
        $before = (string)$this->user('t_mid')['rubies'];
        $money = (string)$this->user('t_mid')['money'];
        $this->get('?mymine&new_mine&ok&t=' . $this->csrfToken());
        self::assertSame($before, (string)$this->user('t_mid')['rubies']);
        self::assertSame(1, (int)$this->dbValue("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_mine'"));
        self::assertSame($money, (string)$this->user('t_mid')['money']);
        self::assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mine WHERE id_user=3'));
        self::assertStringContainsString('Нет доступных ресурсов для добычи', $this->last['body']);
    }
    public function testEmptyMineStorageRendersWithoutMissingTable(): void
    {
        $this->loginAs('t_mid');
        $page = $this->get('?storage');
        self::assertSame(200, $page['code']);
        self::assertStringContainsString('Для продажи ничего нет', $page['body']);
    }
}
