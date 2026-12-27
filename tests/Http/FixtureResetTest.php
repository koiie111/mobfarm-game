<?php
// F-05.01: повторное восстановление удаляет изменения данных и схемы.

final class FixtureResetTest extends HttpTestCase
{
    public function testResetRestoresAnonymousDataSchemaAndMigrations(): void
    {
        self::resetDb();
        $before = $this->user('t_mid');
        $versions = $this->dbValue("SELECT GROUP_CONCAT(CONCAT(version, ':', applied_at) ORDER BY version) FROM schema_migrations");
        $engine = $this->dbValue("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'kolhoz_user'");
        self::db()->query('UPDATE kolhoz_user SET money = 7, nick = CONCAT(nick, \'_changed\') WHERE id = 3');
        self::db()->query('DELETE FROM kolhoz_treeground');
        self::db()->query('ALTER TABLE kolhoz_user ADD reset_probe INT NOT NULL DEFAULT 77');
        $nextId = $this->dbValue("SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'kolhoz_treeground'");
        self::db()->query('ALTER TABLE kolhoz_treeground AUTO_INCREMENT = 9000');
        self::db()->query('CREATE TABLE reset_extra (id INT)');
        self::resetDb();
        $this->assertSame($before, $this->user('t_mid'));
        $this->assertSame($versions, $this->dbValue("SELECT GROUP_CONCAT(CONCAT(version, ':', applied_at) ORDER BY version) FROM schema_migrations"));
        $this->assertSame($engine, $this->dbValue("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'kolhoz_user'"));
        $this->assertSame(8, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_treeground'));
        $this->assertSame($nextId, $this->dbValue("SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'kolhoz_treeground'"));
        $this->assertSame(0, (int)$this->dbValue("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'reset_probe'"));
        $this->assertSame(0, (int)$this->dbValue("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reset_extra'"));
        // Следующий сброс снова даёт тот же результат, включая NULL и enum-поля игрока.
        self::resetDb();
        $this->assertSame($before, $this->user('t_mid'));
    }
}
