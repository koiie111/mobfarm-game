<?php

declare(strict_types=1);
use PHPUnit\Framework\TestCase;

final class CollectiveFlowerbedQuotaProbeTest extends TestCase
{
    public function testRequestCannotExceedAccruedQuota(): void
    {
        $p=proc_open([PHP_BINARY,__DIR__.'/../Support/flowerbed/quota_probe.php'],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($p); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]); self::assertSame(0,proc_close($p),$err);
        $state=json_decode($out,true,512,JSON_THROW_ON_ERROR);
        self::assertSame(3,$state['available']); self::assertFalse($state['claimed']);
        self::assertSame(1000000,$state['ct']['money']); self::assertSame(100,$state['ct']['rubies']);
        self::assertSame(1800000000-3*864,$state['ct']['time_obmen']);
    }
}
