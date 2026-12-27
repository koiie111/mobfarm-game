<?php
declare(strict_types=1);
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
final class ArenaRedirectProbeTest extends TestCase
{
    public static function routes(): array
    {
        $cases=[];
        foreach (['index','add_boy','battle'] as $file) foreach (['leader','opponent'] as $side) $cases[]=[$file,$side];
        return $cases;
    }
    #[DataProvider('routes')]
    public function testExistingBattleStopsBeforeAnyFurtherAction(string $file,string $side): void
    {
        $p=proc_open([PHP_BINARY,__DIR__.'/../Support/arena_redirect/probe.php',$file,$side],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($p);
        $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0,proc_close($p),$err);
        [$status,$queries]=json_decode($out,true,512,JSON_THROW_ON_ERROR);
        self::assertSame(302,$status);
        self::assertCount(2,$queries);
        foreach ($queries as $query) self::assertStringStartsWith('SELECT',ltrim($query));
    }
}
