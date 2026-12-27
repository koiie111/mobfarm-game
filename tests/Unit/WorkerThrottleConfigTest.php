<?php
require_once __DIR__.'/../../inc/config.php';
final class WorkerThrottleConfigTest extends \PHPUnit\Framework\TestCase
{
    public function testDefaultAndEnvironmentOverride(): void
    {
        self::assertSame(1,app_config_load('/nonexistent/db05-config',[])['WORKER_TICK_INTERVAL']);
        self::assertSame(5,app_config_load('/nonexistent/db05-config',['WORKER_TICK_INTERVAL'=>'5'])['WORKER_TICK_INTERVAL']);
        foreach (['0','-1','1.5',(string)PHP_INT_MAX] as $invalid) {
            try {app_config_load('/nonexistent/db05-config',['WORKER_TICK_INTERVAL'=>$invalid]); self::fail('invalid interval');}
            catch (InvalidArgumentException $e) {self::assertStringContainsString('WORKER_TICK_INTERVAL',$e->getMessage());}
        }
    }
}
