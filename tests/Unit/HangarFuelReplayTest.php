<?php

declare(strict_types=1);
use PHPUnit\Framework\TestCase;
final class HangarFuelReplayTest extends TestCase
{
    public function testOldConfirmationCannotRefuelAgainAfterConsumption(): void
    {
        $p=proc_open([PHP_BINARY,__DIR__.'/../Support/hangar/fuel_probe.php'],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($p); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]); self::assertSame(0,proc_close($p),$err);
        self::assertSame(['first'=>850000,'money'=>850000,'gas'=>240,'status'=>409],json_decode($out,true,512,JSON_THROW_ON_ERROR));
    }
    public function testFuelModelsOverfillRollbackAndRole(): void
    {
        $p=proc_open([PHP_BINARY,__DIR__.'/../Support/hangar/fuel_terms_probe.php'],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($p); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]); self::assertSame(0,proc_close($p),$err);
        $rows=json_decode($out,true,512,JSON_THROW_ON_ERROR);
        foreach ([[250,150000],[250,150000],[500,400000],[2500,2400000]] as $i=>[$gas,$cost]) {
            self::assertSame('ok',$rows[$i][0]['status']); self::assertSame($gas,$rows[$i][1]['gas']);
            self::assertSame(5000000-$cost,$rows[$i][1]['money']);
        }
        self::assertSame(-50000,$rows[4][0]['price']); self::assertSame(5050000,$rows[4][1]['money']); self::assertSame(250,$rows[4][1]['gas']);
        self::assertSame('unavailable',$rows[5][0]['status']); self::assertFalse($rows[5][1]['claimed']);
        self::assertSame('exception',$rows[6][0]['status']); self::assertSame(5000000,$rows[6][1]['money']);
        self::assertSame(100,$rows[6][1]['gas']); self::assertFalse($rows[6][1]['claimed']);
    }

}
