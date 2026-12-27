<?php

final class ApricotCatalogMigrationTest extends HttpTestCase
{
    protected function setUp(): void { self::resetDb(); }

    private function migrate(): void
    {
        $migration = require __DIR__ . '/../../migrations/0027_apricot_catalog.php';
        $migration(self::db());
    }

    public function testCorrectsOnlyKnownPriceAndIsIdempotent(): void
    {
        $this->dbExec('UPDATE kolhoz_tree SET cena=1000000 WHERE id=1');
        $before = self::db()->query('SELECT id,name,cena,money,rating,level,work FROM kolhoz_tree WHERE id IN (1,8) ORDER BY id')->fetch_all(MYSQLI_ASSOC);
        $this->migrate();
        $this->migrate();
        $after = self::db()->query('SELECT id,name,cena,money,rating,level,work FROM kolhoz_tree WHERE id IN (1,8) ORDER BY id')->fetch_all(MYSQLI_ASSOC);
        $before[0]['cena'] = '100000';
        self::assertSame($before, $after);
    }

    public function testUnexpectedPriceStopsWithoutChanges(): void
    {
        $this->dbExec('UPDATE kolhoz_tree SET cena=123456 WHERE id=1');
        try { $this->migrate(); self::fail('Ожидался отказ при неизвестной цене'); }
        catch (RuntimeException $e) { self::assertStringContainsString('цена', $e->getMessage()); }
        self::assertSame('123456', (string)$this->dbValue('SELECT cena FROM kolhoz_tree WHERE id=1'));
    }

    public function testWrongNameStopsWithoutChanges(): void
    {
        $this->dbExec("UPDATE kolhoz_tree SET name='Другое дерево',cena=1000000 WHERE id=1");
        try { $this->migrate(); self::fail('Ожидался отказ при неизвестном дереве'); }
        catch (RuntimeException $e) { self::assertStringContainsString('Абрикос', $e->getMessage()); }
        self::assertSame('1000000', (string)$this->dbValue('SELECT cena FROM kolhoz_tree WHERE id=1'));
    }
}
