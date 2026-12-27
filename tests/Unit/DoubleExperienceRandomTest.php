<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
final class DoubleExperienceRandomTest extends TestCase
{
    public function testAllWeekdaysKeepTheirExistingBoundsAndMapping(): void
    {
        foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $index=>$day) {
            $process=proc_open([PHP_BINARY,__DIR__.'/../Support/random/day_probe.php',(string)($index+1)],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
            self::assertIsResource($process);
            $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
            self::assertSame(0,proc_close($process),$err);
            self::assertSame([[1,7],$day,1],json_decode($out,true,512,JSON_THROW_ON_ERROR));
        }
    }
}
