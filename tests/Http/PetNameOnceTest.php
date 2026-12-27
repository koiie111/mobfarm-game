<?php
declare(strict_types=1);

final class PetNameOnceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['rubies'=>6001,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->dbExec('DELETE FROM Grey_Pet WHERE id_user = 3');
        $this->dbExec("INSERT INTO Grey_Pet (id_user,id_pet,name,corm,water,time_corm,time_water,rating,level,brak) VALUES (3,1,'old',1,1,0,0,0,0,0)");
        $this->loginAs('t_mid');
    }

    private function nameToken(): string
    {
        $page=$this->get('?Pet&name',false);
        self::assertSame(200,$page['code']);
        self::assertMatchesRegularExpression("/name='once' value='([0-9a-f]{64})'/",$page['body']);
        preg_match("/name='once' value='([0-9a-f]{64})'/",$page['body'],$match);
        return $match[1];
    }

    private function state(): array
    {
        return [test_amount($this->dbValue('SELECT rubies FROM kolhoz_user WHERE id=3')),(string)$this->dbValue('SELECT name FROM Grey_Pet WHERE id_user=3')];
    }

    public function testRepeatAndExplicitNewAction(): void
    {
        $once=$this->nameToken();
        self::assertSame(403,$this->postRaw('?Pet&name',['name'=>'new','once'=>$once],false)['code']);
        self::assertSame(['6001','old'],$this->state());
        self::assertSame(200,$this->post('?Pet&name',['name'=>'new','once'=>$once],false)['code']);
        self::assertSame(['5001','new'],$this->state());
        self::assertSame(409,$this->post('?Pet&name',['name'=>'new','once'=>$once],false)['code']);
        self::assertSame(['5001','new'],$this->state());
        $another=$this->nameToken();
        self::assertSame(200,$this->post('?Pet&name',['name'=>'new','once'=>$another],false)['code']);
        self::assertSame(['4001','new'],$this->state());
    }

    public function testInvalidAndCompoundActionsDoNotCharge(): void
    {
        $once=$this->nameToken();
        self::assertSame(409,$this->post('?Pet&name',['name'=>'new','once'=>'bad'],false)['code']);
        self::assertSame(400,$this->post('?Pet&name&corm',['name'=>'new','once'=>$once],false)['code']);
        self::assertSame(['6001','old'],$this->state());
        self::assertSame(200,$this->post('?Pet&name',['name'=>'new','once'=>$once],false)['code']);
        self::assertSame(['5001','new'],$this->state());
    }

    public function testSqlFailureRestoresBalanceAndToken(): void
    {
        $once=$this->nameToken();
        self::assertTrue(self::db()->query("ALTER TABLE Grey_Pet ADD CONSTRAINT reject_pet_name CHECK (name <> 'blocked')"),self::db()->error);
        try {
            self::assertSame(500,$this->post('?Pet&name',['name'=>'blocked','once'=>$once],false)['code']);
            self::assertSame(['6001','old'],$this->state());
            self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$once)]));
        } finally {
            self::db()->query('ALTER TABLE Grey_Pet DROP CHECK reject_pet_name');
        }
        self::assertSame(200,$this->post('?Pet&name',['name'=>'new','once'=>$once],false)['code']);
        self::assertSame(['5001','new'],$this->state());
    }
}
