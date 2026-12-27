<?php
declare(strict_types=1);

final class GameWordingTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
    }

    public function testCorrectedCatalogsPreserveCustomNamesOnRetry(): void
    {
        self::assertSame('Сон-трава', $this->dbValue('SELECT name FROM kolhoz_plant WHERE id=300'));
        self::assertSame('Шиншилла', $this->dbValue('SELECT name FROM kolhoz_pet WHERE id=10'));
        self::assertSame('Морской ёж', $this->dbValue('SELECT name FROM kolhoz_fish WHERE id=21'));
        self::assertSame('С днём рождения', $this->dbValue('SELECT name FROM kolhoz_gift WHERE id=66'));
        $this->dbExec('UPDATE kolhoz_plant SET name=? WHERE id=300', ['Мой сорт']);
        $migrate = require __DIR__.'/../../migrations/0040_catalog_spelling.php';
        $migrate(self::db());
        self::assertSame('Мой сорт', $this->dbValue('SELECT name FROM kolhoz_plant WHERE id=300'));
    }

    public function testCorrectedSmileCodesKeepOldMessagesReadable(): void
    {
        $this->loginAs('t_mid');
        $list = $this->get('?smiles')['body'];
        self::assertStringContainsString('.мороженое.', $list);
        self::assertStringNotContainsString('.морожено.', $list);
        $this->dbExec("INSERT INTO kolhoz_chat (id,id_user,type,name,admod) VALUES (9001,1,'room','Комната','0')");
        $this->dbExec("INSERT INTO kolhoz_chat (id_user,mother,type,msg,time) VALUES (1,9001,'komm',?,?)",
            ['.морожено. .мороженое.', time()]);
        $chat = $this->get('?chat=9001')['body'];
        self::assertSame(2, substr_count($chat, 'images/smiles/morozheno.gif'));
    }

    public function testHiredWorkerIsShownInShop(): void
    {
        $this->setUser('t_mid', ['workman'=>1, 'workman_time'=>time()+3600]);
        $this->loginAs('t_mid');
        $page = $this->get('?shop=workman');
        self::assertSame(200, $page['code']);
        self::assertStringContainsString('Моя работница', $page['body']);
    }

    public function testSupportDescribesThisGame(): void
    {
        $this->loginAs('t_mid');
        $page = $this->get('?support');
        self::assertSame(200, $page['code']);
        self::assertStringContainsString('в течение трёх суток', $page['body']);
        self::assertStringNotContainsString('Ресторан', $page['body']);
    }
}
