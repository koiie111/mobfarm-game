<?php

declare(strict_types=1);
use PHPUnit\Framework\TestCase;
final class HelicopterPurchaseNonceTest extends TestCase
{
    public function testReplayRollbackRoleAndSecondExchangeSet(): void
    {
        $p=proc_open([PHP_BINARY,__DIR__.'/../Support/helicopter/purchase_probe.php'],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($p); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]); self::assertSame(0,proc_close($p),$err);
        $rows=json_decode($out,true,512,JSON_THROW_ON_ERROR);
        self::assertSame(['ok','error',409],array_slice($rows[0],0,3));
        self::assertSame(15000,$rows[0][3]['rubies']); self::assertSame(500,$rows[0][3]['tehnika']);
        self::assertSame(1,$rows[0][3]['slots'][1]['heli']); self::assertSame(0,$rows[0][3]['slots'][2]['heli']);
        self::assertSame(20000,$rows[1]['rubies']); self::assertSame(0,$rows[1]['tehnika']); self::assertSame([],$rows[1]['claims']);
        self::assertSame('error',$rows[2][0]); self::assertSame([],$rows[2][1]['claims']);
        self::assertSame(['ok','error',409],array_slice($rows[3],0,3));
        self::assertSame(15000,$rows[3][3]['rubies']); self::assertSame(3000,$rows[3][3]['tehnika']);
        self::assertSame(4,$rows[3][3]['slots'][1]['heli']); self::assertSame(1,$rows[3][3]['slots'][4]['heli']);
        self::assertSame(2,$rows[3][3]['slots'][5]['heli']); self::assertSame(3,$rows[3][3]['slots'][6]['heli']);
    }
}
