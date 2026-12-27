<?php

use PHPUnit\Framework\Attributes\DataProvider;

final class HuntingDoubleExperienceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_mid');
        $this->setUser('t_mid', ['level'=>35,'rating'=>100,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->dbExec('DELETE FROM oxota WHERE ids=3');
        $this->dbExec('INSERT INTO oxota (ids,time_s,date_r,patron,zver_a) VALUES (3,1,1,10,50)');
    }

    public function testExchangeAppliesUniversalBonusesBeforeCalendar(): void
    {
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user=3');
        $this->setUser('t_mid', ['expdouble'=>date('D'), 'scarecrow_time'=>time()+3600, 'vetriak_time'=>time()+3600, 'time_drakon'=>time()+3600]);
        $this->post('?ohota_prod_zver&action=1', ['once' => $this->renderedActionToken('?ohota_xran')], false);
        self::assertSame(56000100, (int)$this->user('t_mid')['rating']);
    }

    public static function days(): array
    {
        return ['обычный'=>[false,3500100], 'двойной'=>[true,7000100]];
    }

    #[DataProvider('days')]
    public function testExchangeAndRepeatRespectCalendar(bool $double,int $expected): void
    {
        $this->setUser('t_mid', ['expdouble'=>date('D',time()+($double?0:3*86400))]);
        $path='?ohota_prod_zver&action=1';
        self::assertSame(403,$this->get($path,false)['code']);
        self::assertSame(50,(int)$this->dbValue('SELECT zver_a FROM oxota WHERE ids=3'));
        self::assertSame(100,(int)$this->user('t_mid')['rating']);
        $form = ['once' => $this->renderedActionToken('?ohota_xran')];
        $response=$this->post($path,$form,false);
        self::assertSame(200,$response['code']);
        self::assertSame($expected,(int)$this->user('t_mid')['rating']);
        self::assertSame(0,(int)$this->dbValue('SELECT zver_a FROM oxota WHERE ids=3'));
        self::assertSame(409, $this->post($path,$form,false)['code']);
        self::assertSame($expected,(int)$this->user('t_mid')['rating']);
        self::assertSame(0,(int)$this->dbValue('SELECT zver_a FROM oxota WHERE ids=3'));
    }
}
