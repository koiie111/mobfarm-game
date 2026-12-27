<?php

use PHPUnit\Framework\Attributes\DataProvider;

final class CellarMarketJourneyTest extends HttpTestCase
{
    public static function harvestLinks(): array
    {
        return [['harvest2='], ['harvest_all2&']];
    }

    #[DataProvider('harvestLinks')]
    public function testHarvestMovesJarsAndSaleCreditsRubies(string $harvest): void
    {
        self::resetDb();
        $this->setUser('t_novice', [
            'level' => 35, 'rubies' => 100, 'harvester2' => 1, 'time_yastreb' => 0,
            'double_res' => 0, 'gardener' => 0, 'trofim' => 0, 'workman' => 0,
        ]);
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user=2');
        $this->dbExec('DELETE FROM kolhoz_market WHERE id_user=2');
        $this->dbExec('DELETE FROM kolhoz_polka2 WHERE id_user=2');
        $this->dbExec('UPDATE kolhoz_plant2 SET rubies=12, `count`=1 WHERE id=277');
        $this->dbExec("INSERT INTO kolhoz_polka2 (id_user,id_plant2,cultivator2,soil2,time) VALUES (2,277,'1','1',0)");
        $this->loginAs('t_novice');

        $cellar = $this->get('?mycellar');
        $receipt = $this->get($this->actionLink($cellar['body'], '?mycellar&'.$harvest));
        self::assertSame(1, (int)$this->dbValue('SELECT SUM(`count`) FROM kolhoz_market WHERE id_user=2 AND id_plant2=277'));
        self::assertSame('100', test_amount($this->user('t_novice')['rubies']));
        self::assertStringContainsString('Продать за рубины', $receipt['body']);
        $market = $this->get($this->actionLink($receipt['body'], '?market'));
        $this->get($this->actionLink($market['body'], '?market&sell_all'));
        self::assertSame('112', test_amount($this->user('t_novice')['rubies']));
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_market WHERE id_user=2'));
        self::assertStringNotContainsString('Продать за рубины', $this->get('?mycellar')['body']);
    }

    private function actionLink(string $html, string $prefix): string
    {
        preg_match('~href=[\'"]('.preg_quote($prefix, '~').'[^\'"]*)[\'"]~', $html, $match);
        self::assertNotEmpty($match, $prefix);
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    }
}
