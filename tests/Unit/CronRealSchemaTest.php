<?php
final class CronRealSchemaTest extends \PHPUnit\Framework\TestCase
{
    public function testCronHarvestOnMigratedSeed(): void
    {
        if (getenv('MIGRATED_ECONOMY_TEST')!=='1') $this->markTestSkipped('Нужна отдельная анонимная БД с миграцией 0029.');
        $this->assertSame('kolhoz_test',getenv('DB_NAME'));
        foreach ([['g2','ok'],['g2','fail'],['g3','ok'],['g3','fail']] as [$script,$mode]) {
            $cmd=escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../Support/schema/migrated_cron.php').' '.escapeshellarg($script).' '.escapeshellarg($mode);
            exec($cmd.' 2>&1',$out,$status); $this->assertSame(0,$status,implode("\n",$out));
            $this->assertStringStartsWith('OK ',end($out)); $out=[];
        }
    }
}
