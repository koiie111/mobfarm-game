<?php
final class BuyRecipeReplayTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice',['level'=>99,'rubies'=>100000]);
        $this->loginAs('t_novice');
    }

    private function action(): string
    {
        $page=$this->get('?buy_plant2')['body'];
        preg_match("~href=['\"](\\?buy_plant2&select=\\d+&page=\\d+&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$m);
        self::assertNotEmpty($m);
        return $m[1];
    }

    public function testOldLinkCannotBuyTwiceButNewPageCan(): void
    {
        $user=$this->user('t_novice'); $path=$this->action();
        parse_str(parse_url($path,PHP_URL_QUERY),$params);
        $product=(int)$params['select'];
        $price=(int)floor((float)$this->dbValue('SELECT cena FROM kolhoz_plant2 WHERE id=?',[$product])*115);
        $before=(int)$this->dbValue("SELECT COALESCE(SUM(count),0) FROM kolhoz_market WHERE id_user=? AND id_plant2=? AND arena='0'",[$user['id'],$product]);
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(409,$this->get($path,false)['code']);
        self::assertSame($before+100,(int)$this->dbValue("SELECT COALESCE(SUM(count),0) FROM kolhoz_market WHERE id_user=? AND id_plant2=? AND arena='0'",[$user['id'],$product]));
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame($before+200,(int)$this->dbValue("SELECT COALESCE(SUM(count),0) FROM kolhoz_market WHERE id_user=? AND id_plant2=? AND arena='0'",[$user['id'],$product]));
        self::assertSame((int)$user['rubies']-2*$price,(int)$this->user('t_novice')['rubies']);
    }

    public function testVegetableTokenCannotBuyRecipe(): void
    {
        $vegetables=$this->get('?buy_plant')['body'];
        preg_match('/[&?]once=([a-f0-9]{64})/',$vegetables,$m);
        self::assertNotEmpty($m);
        $valid=$this->action();
        $wrong=preg_replace('/once=[a-f0-9]{64}/','once='.$m[1],$valid);
        self::assertSame(409,$this->get($wrong,false)['code']);
        self::assertSame(200,$this->get($valid,false)['code']);
    }
}
