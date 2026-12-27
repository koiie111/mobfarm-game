<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../../inc/lib/collective_buildings.php';

final class CollectiveBuildingTermsTest extends TestCase
{
    public function testOriginalPricesAndExperience(): void
    {
        $cases=[
            'soil'=>[[10000,7500000000],[5500,100000]],
            'irrigate'=>[[10000,7500000000],[5500,1000000]],
            'school'=>[[7000,5000000000],[3000,1000000]],
            'vet'=>[[10000,7500000000],[5500,0]],
            'bank'=>[[10000,7500000000],[5500,0]],
            'lib'=>[[10000,2500000000],null],
            'greenhouse'=>[[10000,7500000000],[5500,0]],
        ];
        foreach ($cases as $name=>[$first,$next]) {
            self::assertSame(['price'=>$first[0], 'rating'=>$first[1]],collective_building_terms($name,0),$name);
            $actual=collective_building_terms($name,1);
            self::assertSame($next===null ? null : ['price'=>$next[0],'rating'=>$next[1]],$actual,$name);
            self::assertNull(collective_building_terms($name,20),$name);
        }
    }

    public function testSyntheticTransactionRejectsReplayAndRollsBack(): void
    {
        $p=proc_open([PHP_BINARY,__DIR__.'/../Support/collective_buildings_probe.php'],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($p); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]); self::assertSame(0,proc_close($p),$err);
        $rows=json_decode($out,true,512,JSON_THROW_ON_ERROR);
        self::assertSame('ok',$rows[0][0]['status']); self::assertSame(409,$rows[0][2]);
        self::assertSame(['soil'=>1,'rubies'=>10000,'rating'=>7500000000,'status'=>1,'claimed'=>true],$rows[0][3]);
        self::assertSame(['soil'=>0,'rubies'=>20000,'rating'=>0,'status'=>1,'claimed'=>false],$rows[1]);
        self::assertSame('unavailable',$rows[2][0]['status']); self::assertFalse($rows[2][1]['claimed']);
    }

    public function testUnrecognisedFieldIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        collective_building_terms('rubies',0);
    }
}
