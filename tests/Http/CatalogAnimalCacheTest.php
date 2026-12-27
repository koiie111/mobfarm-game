<?php
use PHPUnit\Framework\Attributes\DataProvider;
final class CatalogAnimalCacheTest extends HttpTestCase
{
    private array $grounds=[];
    protected function setUp(): void
    {
        if (!getenv('CATALOG_CACHE_DIR') || !getenv('CATALOG_INSTALLATION')) self::markTestSkipped('Requires isolated shared cache.');
        self::resetDb();
        $this->dbExec("UPDATE kolhoz_user SET status='3',dostup='1',sv='0',gardener='0',conveyor=1,conveyor2=1 WHERE id=3");
        foreach (['pet','tree'] as $kind) {
            $this->dbExec("INSERT INTO `kolhoz_$kind` (id,name,cena,money,rating,level,work) VALUES (9001,'Синтетический каталог',1000,200,300,10,'Работа')");
            $this->dbExec("INSERT INTO `kolhoz_{$kind}ground` (id_user,id_pet,time,time_money2,last_rf) VALUES (3,9001,?,14400,?)",[time()+3600,time()]);
            $this->grounds[$kind]=(int)self::db()->insert_id;
        }
        $this->loginAs('t_mid');
        $this->extraHeaders=['Referer: '.TEST_BASE.'/?admin'];
    }
    public static function kinds(): array { return ['pet'=>['pet','mypetfarm','pets'],'tree'=>['tree','mytreefarm','trees']]; }
    #[DataProvider('kinds')]
    public function testAdminPriceAndIncomeAreVisibleImmediately(string $kind,string $route,string $module): void
    {
        $before=$this->get('?'.$route.'&moderate');
        self::assertMatchesRegularExpression('~\?'.$route.'&sell='.$this->grounds[$kind]."'[^>]*>.*?class='title'>500</span>~s",$before['body']);
        $this->post('?admin='.$module.'&edit=9001',['ok'=>'Сохранить','name'=>'Обновлённый каталог','cena'=>2468,'money'=>300,'rating'=>300,'level'=>10,'work'=>'Работа'],false);
        self::assertSame('2468',(string)$this->dbValue("SELECT cena FROM `kolhoz_$kind` WHERE id=9001"));
        self::assertSame('300',(string)$this->dbValue("SELECT money FROM `kolhoz_$kind` WHERE id=9001"));
        $after=$this->get('?'.$route.'&moderate');
        self::assertMatchesRegularExpression('~\?'.$route.'&sell='.$this->grounds[$kind]."'[^>]*>.*?class='title'>1234</span>~s",$after['body']);
        $this->dbExec('UPDATE kolhoz_user SET conveyor=0,conveyor2=0 WHERE id=3');
        $income=$this->get('?'.$route);
        self::assertStringContainsString('Обновлённый каталог',$income['body']);
        self::assertMatchesRegularExpression('~\?'.$route.'&money='.$this->grounds[$kind]."[^']*'[^>]*>.*?class='title'>300</span>~s",$income['body']);
    }
    #[DataProvider('kinds')]
    public function testIncomeActionReadsLivePriceInsideTransaction(string $kind,string $route,string $module): void
    {
        $this->dbExec('UPDATE kolhoz_user SET conveyor=0,conveyor2=0 WHERE id=3');
        $this->dbExec('UPDATE kolhoz_collective SET nalog=0');
        $page=$this->get('?'.$route,false); // Сохраняем намеренно устаревшее значение для отображения.
        $pattern='~href=[\'"](\?'.preg_quote($route,'~').'&money='.$this->grounds[$kind].'&t=[a-f0-9]{64}&once=[a-f0-9]{64})[\'"]~';
        self::assertMatchesRegularExpression($pattern,$page['body']);
        preg_match($pattern,$page['body'],$matches);
        $action=html_entity_decode($matches[1],ENT_QUOTES | ENT_HTML5,'UTF-8');
        $this->dbExec("UPDATE `kolhoz_$kind` SET money=300 WHERE id=9001");
        $before=(int)$this->dbValue('SELECT money FROM kolhoz_user WHERE id=3');
        self::assertSame(200,$this->get($action,false)['code']);
        self::assertSame($before+300,(int)$this->dbValue('SELECT money FROM kolhoz_user WHERE id=3'));
    }
    #[DataProvider('kinds')]
    public function testWarmDisplayHasNoCatalogQueries(string $kind,string $route,string $module): void
    {
        if (getenv('RUN_CATALOG_QUERY_TEST')!=='1') self::markTestSkipped('Requires isolated general_log privileges.');
        $this->get('?'.$route);
        $queries=(new QueryCounter())->capture(fn() => $this->get('?'.$route));
        $name='kolhoz_'.$kind;
        self::assertCount(0,array_filter($queries,static fn(string $sql): bool => (bool)preg_match('/\\b(?:FROM|JOIN)\\s+`?'.preg_quote($name,'/').'`?\\b/i',$sql)));
    }
}
