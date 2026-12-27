<?php
final class RealMigratedEconomyTest extends \PHPUnit\Framework\TestCase
{
    public function testActionsUseTheFullyMigratedSeedSchema(): void
    {
        if (getenv('MIGRATED_ECONOMY_TEST')!=='1') $this->markTestSkipped('Нужна отдельная анонимная БД со всеми миграциями до 0029.');
        $this->assertSame('kolhoz_test',getenv('DB_NAME'));
        foreach ([['migrated_actions.php'],['migrated_cron.php','g2'],['migrated_cron.php','g2','fail'],['migrated_cron.php','g3'],['migrated_cron.php','g3','fail']] as $case) {
            $script=array_shift($case);
            $cmd=escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../Support/schema/'.$script);
            foreach ($case as $arg) $cmd.=' '.escapeshellarg($arg);
            exec($cmd.' 2>&1',$out,$status);
            $this->assertSame(0,$status,implode("\n",$out));
            $this->assertStringStartsWith('OK ',end($out));
            $out=[];
        }
    }
}
