<?php
use PHPUnit\Framework\Attributes\DataProvider;

final class AnimalUpgradeAllHttpTest extends HttpTestCase
{
    public static function kinds(): array { return [['mypetfarm','kolhoz_petground'],['mytreefarm','kolhoz_treeground']]; }
    #[DataProvider('kinds')]
    public function testRepeatChargesOnlyRemainingLevels(string $page,string $ground): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        self::db()->query('UPDATE kolhoz_user SET level=99,money=500000 WHERE id=3');
        self::db()->query("UPDATE `$ground` SET level=18 WHERE id=1");
        $body=$this->get('?'.$page.'&moderate',false)['body'];
        preg_match("~href=['\"](\\?".$page."&level_all=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$body,$match);
        self::assertNotEmpty($match);
        $url=$match[1];
        $this->assertSame(403,$this->get('?'.$page.'&level_all=1',false)['code']);
        $this->get($url);
        $this->assertSame(20,(int)$this->dbValue("SELECT level FROM `$ground` WHERE id=1"));
        $money=$this->dbValue('SELECT money FROM kolhoz_user WHERE id=3');
        $this->assertSame(461000,(int)$money);
        $this->get($url,false);
        $this->assertSame($money,$this->dbValue('SELECT money FROM kolhoz_user WHERE id=3'));
    }
}
