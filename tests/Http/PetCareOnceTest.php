<?php
declare(strict_types=1);
use PHPUnit\Framework\Attributes\DataProvider;

final class PetCareOnceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['rubies'=>20001,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->dbExec('DELETE FROM Grey_Pet WHERE id_user=3');
        $this->dbExec("INSERT INTO Grey_Pet (id_user,id_pet,name,corm,water,time_corm,time_water,rating,level,brak) VALUES (3,1,'old',1,1,0,0,0,0,0)");
        $this->loginAs('t_mid');
    }
    public static function actions(): array { return [['corm',200],['water',100]]; }
    private function tokenFor(string $action): string
    {
        $page=$this->get('?Pet',false); self::assertSame(200,$page['code']);
        $pattern='~\\?Pet&'.preg_quote($action,'~').'&t=[0-9a-f]{64}&once=([0-9a-f]{64})~';
        self::assertMatchesRegularExpression($pattern,$page['body']);preg_match($pattern,$page['body'],$m);return $m[1];
    }
    private function state(): array
    {
        return [test_amount($this->dbValue('SELECT rubies FROM kolhoz_user WHERE id=3')),self::db()->query('SELECT rating,time_corm,time_water FROM Grey_Pet WHERE id_user=3')->fetch_assoc()];
    }

    #[DataProvider('actions')]
    public function testOldLinkCannotChargeAfterCooldown(string $action,int $reward): void
    {
        $once=$this->tokenFor($action);$path='?Pet&'.$action.'&once='.$once;
        self::assertSame(403,$this->get($path,false)['code']);
        self::assertSame(200,$this->get($path.'&t='.$this->csrfToken(),false)['code']);
        [$rubies,$pet]=$this->state();self::assertSame('15001',$rubies);self::assertSame($reward,(int)$pet['rating']);
        self::assertGreaterThan(time(),(int)$pet['time_'.$action]);
        $this->dbExec('UPDATE Grey_Pet SET time_'.$action.'=0 WHERE id_user=3');
        self::assertSame(409,$this->get($path.'&t='.$this->csrfToken(),false)['code']);
        [$rubies,$pet]=$this->state();self::assertSame('15001',$rubies);self::assertSame($reward,(int)$pet['rating']);
        $fresh=$this->tokenFor($action);
        self::assertSame(200,$this->get('?Pet&'.$action.'&once='.$fresh.'&t='.$this->csrfToken(),false)['code']);
        [$rubies,$pet]=$this->state();self::assertSame('10001',$rubies);self::assertSame($reward*2,(int)$pet['rating']);
    }

    #[DataProvider('actions')]
    public function testSqlFailureRollsBackAndTokenCanBeRetried(string $action,int $reward): void
    {
        $once=$this->tokenFor($action);$path='?Pet&'.$action.'&once='.$once.'&t='.$this->csrfToken();
        self::assertTrue(self::db()->query('ALTER TABLE Grey_Pet ADD CONSTRAINT reject_pet_care CHECK (rating = 0)'),self::db()->error);
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            [$rubies,$pet]=$this->state();self::assertSame('20001',$rubies);self::assertSame(0,(int)$pet['rating']);self::assertSame(0,(int)$pet['time_'.$action]);
            self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$once)]));
        } finally { self::db()->query('ALTER TABLE Grey_Pet DROP CHECK reject_pet_care'); }
        self::assertSame(200,$this->get($path,false)['code']);
        [$rubies,$pet]=$this->state();self::assertSame('15001',$rubies);self::assertSame($reward,(int)$pet['rating']);
    }

    #[DataProvider('actions')]
    public function testStrictBalanceAndScope(string $action,int $reward): void
    {
        $other=$action==='corm'?'water':'corm';$once=$this->tokenFor($action);
        self::assertSame(409,$this->get('?Pet&'.$other.'&once='.$once.'&t='.$this->csrfToken(),false)['code']);
        $this->setUser('t_mid',['rubies'=>5000]);
        $path='?Pet&'.$action.'&once='.$once.'&t='.$this->csrfToken();
        self::assertSame(200,$this->get($path,false)['code']);
        [$rubies,$pet]=$this->state();self::assertSame('5000',$rubies);self::assertSame(0,(int)$pet['rating']);
        $this->setUser('t_mid',['rubies'=>5001]);
        self::assertSame(200,$this->get($path,false)['code']);
        [$rubies,$pet]=$this->state();self::assertSame('1',$rubies);self::assertSame($reward,(int)$pet['rating']);
    }

    public function testEveryCompoundPairIsRejectedBeforeWrites(): void
    {
        $keys=['name','corm','water','NoZags','YesZags','Razvod'];$before=$this->state();
        for ($i=0;$i<count($keys);$i++) for ($j=$i+1;$j<count($keys);$j++) {
            $path='?Pet&'.$keys[$i].'&'.$keys[$j];
            self::assertSame(403,$this->get($path,false)['code']);
            self::assertSame(400,$this->get($path.'&t='.$this->csrfToken(),false)['code']);
            self::assertSame($before,$this->state());
        }
    }
}
