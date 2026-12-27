<?php
final class WorkerThrottleHttpTest extends HttpTestCase
{
    protected function setUp(): void {self::resetDb();}
    public function testNextTickLimitsWorkersButNotPresenceOrLaterRequest(): void
    {
        $this->setUser('t_mid',['gardener'=>1,'garden_time'=>time()+3600,'trofim'=>0,'workman'=>0]);
        $this->dbExec("UPDATE kolhoz_ground SET id_plant=1,soil='1',time=?,time_water=0 WHERE id=3 AND id_user=3",[time()+3600]);
        $this->loginAs('t_mid');
        $this->dbExec('UPDATE kolhoz_user SET worker_next_tick_us=0 WHERE id=3');
        $this->get('?myfarm');
        self::assertSame(200,$this->last['code']);
        self::assertGreaterThan(time(),(int)$this->dbValue('SELECT time_water FROM kolhoz_ground WHERE id=3'));
        $next=(int)$this->dbValue('SELECT worker_next_tick_us FROM kolhoz_user WHERE id=3');
        self::assertGreaterThan(time()*1000000,$next);
        $this->dbExec('UPDATE kolhoz_ground SET time_water=0 WHERE id=3');
        $this->dbExec('UPDATE kolhoz_user SET date_last=0 WHERE id=3');
        $this->get('?myfarm');
        self::assertSame(0,(int)$this->dbValue('SELECT time_water FROM kolhoz_ground WHERE id=3'));
        self::assertGreaterThan(0,(int)$this->dbValue('SELECT date_last FROM kolhoz_user WHERE id=3'));
        self::assertSame($next,(int)$this->dbValue('SELECT worker_next_tick_us FROM kolhoz_user WHERE id=3'));
        $this->dbExec('UPDATE kolhoz_user SET worker_next_tick_us=0 WHERE id=3');
        $this->get('?myfarm');
        self::assertGreaterThan(time(),(int)$this->dbValue('SELECT time_water FROM kolhoz_ground WHERE id=3'));
    }
}
