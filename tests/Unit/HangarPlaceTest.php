<?php

declare(strict_types=1);
use PHPUnit\Framework\TestCase;

final class HangarPlaceTest extends TestCase
{
    public function testSyntheticReplayRollbackAndRole(): void
    {
        $p=proc_open([PHP_BINARY,__DIR__.'/../Support/hangar/place_probe.php'],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($p); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]); self::assertSame(0,proc_close($p),$err);
        $rows=json_decode($out,true,512,JSON_THROW_ON_ERROR);
        self::assertSame(['ok','unavailable',409,['role'=>1,'money'=>1000000,'places'=>1,'claimed'=>true]],$rows[0]);
        self::assertSame(['role'=>1,'money'=>2000000,'places'=>0,'claimed'=>false],$rows[1]);
        self::assertSame('unavailable',$rows[2][0]); self::assertFalse($rows[2][1]['claimed']);
    }
}
