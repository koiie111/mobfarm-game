<?php

use PHPUnit\Framework\Attributes\DataProvider;

final class Php08PrecisionHttpTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
    }

    public function testAdminHistoryShowsSignedExactDecimalDifference(): void
    {
        $this->loginAs('t_admin');
        $this->dbExec("INSERT INTO admin_mod_log (id_user,id_komu,type,one_value,two_value,time) VALUES (1,2,'money_log',?,?,?)", ['9007199254740993.123457','9007199254740993.123456',time()]);
        $page=$this->get('?admin_mod=2&log',false);
        self::assertSame(200,$page['code']);
        self::assertStringContainsString('9007199254740993.123457 → 9007199254740993.123456',$page['body']);
        self::assertStringContainsString('-0.000001 монет',$page['body']);
    }

    public static function sales(): array
    {
        return [
            ['mypetfarm','kolhoz_petground','kolhoz_pet','101',50],
            ['mypetfarm','kolhoz_petground','kolhoz_pet','1',null],
            ['mypetfarm','kolhoz_petground','kolhoz_pet','9007199254740992',null],
            ['mytreefarm','kolhoz_treeground','kolhoz_tree','101',50],
            ['mytreefarm','kolhoz_treeground','kolhoz_tree','1',0],
            ['mytreefarm','kolhoz_treeground','kolhoz_tree','9007199254740992',null],
        ];
    }

    #[DataProvider('sales')]
    public function testSingleSalePreviewAndPayout(string $route, string $ground, string $catalog, string $price, ?int $payout): void
    {
        $this->setUser('t_mid',['level'=>99,'sv'=>0,'money'=>1000,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_mid');
        $id=(int)$this->dbValue("SELECT MIN(id) FROM `$catalog`");
        $slot=(int)$this->dbValue("SELECT MIN(id) FROM `$ground` WHERE id_user=3");
        $this->dbExec("UPDATE `$ground` SET id_pet=0 WHERE id_user=3");
        $this->dbExec("UPDATE `$ground` SET id_pet=? WHERE id=?",[$id,$slot]);
        self::db()->query("ALTER TABLE `$catalog` MODIFY cena BIGINT DEFAULT 0");
        $this->dbExec("UPDATE `$catalog` SET cena=? WHERE id=?",[$price,$id]);
        $page=$this->get('?'.$route.'&moderate',false);
        self::assertSame(200,$page['code']);
        $link='?'.$route.'&sell='.$slot;
        if ($payout===null) {
            self::assertStringNotContainsString("href='$link'",$page['body']);
            self::assertStringContainsString('Продажа сейчас недоступна',$page['body']);
            if ($price === '1') {
                $confirmation=$this->decodedLinks($this->get($link,false)['body']);
                self::assertSame(1,preg_match('~href="('.preg_quote($link,'~').'&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$confirmation,$match));
                self::assertSame(200, $this->get($match[1])['code']);
                self::assertSame(1000,(int)$this->user('t_mid')['money']);
            }
            self::assertSame($id,(int)$this->dbValue("SELECT id_pet FROM `$ground` WHERE id=?",[$slot]));
            return;
        }
        self::assertMatchesRegularExpression('~'.preg_quote($link,'~')."'[^>]*>[^<]+</a> за <span><img [^>]+> <span\s+class='title'>".$payout.'</span>~s',$page['body']);
        $confirmation=$this->decodedLinks($this->get($link,false)['body']);
        self::assertSame(1,preg_match('~href="('.preg_quote($link,'~').'&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$confirmation,$match));
        $this->get($match[1],false);
        self::assertSame(1000+$payout,(int)$this->user('t_mid')['money']);
        self::assertSame(0,(int)$this->dbValue("SELECT id_pet FROM `$ground` WHERE id=?",[$slot]));
    }

    public function testTreePreviewWithWindmillMatchesCollectedIncome(): void
    {
        $this->setUser('t_mid',['level'=>99,'money'=>1000,'sv'=>0,'gardener'=>0,'workman'=>0,'conveyor2'=>1,'vetriak_time'=>time()+3600]);
        $this->loginAs('t_mid');
        $this->dbExec('UPDATE kolhoz_treeground SET id_pet=0 WHERE id_user=3');
        $this->dbExec('UPDATE kolhoz_tree SET money=100 WHERE id=1');
        $this->dbExec('UPDATE kolhoz_treeground SET id_pet=1,time_money2=14400,last_rf=?,time=? WHERE id=1 AND id_user=3',[time()+3600,time()+3600]);
        $page=$this->get('?mytreefarm',false);
        self::assertSame(200,$page['code']);
        self::assertMatchesRegularExpression("~money=1[^>]*>Собрать урожай</a> за <span><img [^>]+> <span\s+class='title'>480</span>~s",$page['body']);
        self::assertMatchesRegularExpression("~money_all[^>]*>Собрать у всех урожай</a> за <span><img [^>]+> <span\s+class='title'>480</span>~s",$page['body']);
        $links=$this->decodedLinks($page['body']);
        self::assertSame(1,preg_match('~href="(\?mytreefarm&money=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$links,$match));
        $this->get($match[1],false);
        self::assertEqualsWithDelta(1480,(float)$this->user('t_mid')['money'],0.000001);
    }

    public function testNegativeTimeDoesNotOfferIncome(): void
    {
        $this->setUser('t_mid',['level'=>99,'sv'=>0,'gardener'=>0,'workman'=>0,'conveyor'=>1,'conveyor2'=>1]);
        $this->loginAs('t_mid');
        foreach (['mypetfarm'=>'kolhoz_petground','mytreefarm'=>'kolhoz_treeground'] as $route=>$ground) {
            foreach ([-1,-14401] as $seconds) {
                $this->dbExec("UPDATE `$ground` SET id_pet=0 WHERE id_user=3");
                $this->dbExec("UPDATE `$ground` SET id_pet=1,time_money2=?,last_rf=?,time=? WHERE id=1 AND id_user=3",[$seconds,time()+3600,time()+3600]);
                $page=$this->get('?'.$route,false);
                self::assertSame(200,$page['code']);
                self::assertStringNotContainsString('?'.$route.'&money=1&t=',$page['body']);
                self::assertStringNotContainsString('?'.$route.'&money_all&t=',$page['body']);
            }
        }
    }
}
