<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
final class StateOrderRandomTest extends TestCase
{
    public function testTypeAndDurationKeepTheirOriginalRanges(): void
    {
        foreach ([1=>'rating',3=>'harvest',6=>'harvest',9=>'harvest'] as $draw=>$type) {
            $process=proc_open([PHP_BINARY,__DIR__.'/../Support/random/order_probe.php',(string)$draw],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
            self::assertIsResource($process);
            $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
            self::assertSame(0,proc_close($process),$err);
            [$bounds,$queries]=json_decode($out,true,512,JSON_THROW_ON_ERROR);
            self::assertSame([[1,9],[1,9]],$bounds);
            self::assertCount(1,$queries);
            self::assertStringContainsString("`type` = '$type'",$queries[0]);
            self::assertStringContainsString("`time` = '260740'",$queries[0]);
        }
    }
}
