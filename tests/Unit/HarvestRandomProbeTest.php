<?php
declare(strict_types=1);
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
final class HarvestRandomProbeTest extends TestCase
{
    public static function cases(): array { return [['single',1,[1,40],true],['single',20,[1,40],true],['single',2,[1,40],false],['all',5,[1,10],true],['all',2,[1,10],false]]; }
    #[DataProvider('cases')]
    public function testDiamondChanceRetainsBounds(string $mode,int $draw,array $bounds,bool $diamond): void
    {
        $p=proc_open([PHP_BINARY,__DIR__.'/../Support/random/harvest_probe.php',$mode,(string)$draw],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($p); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0,proc_close($p),$err); self::assertSame([$bounds,$diamond,10],json_decode($out,true,512,JSON_THROW_ON_ERROR));
    }
}
