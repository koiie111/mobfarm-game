<?php
declare(strict_types=1);
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
final class HuntRandomProbeTest extends TestCase
{
    public static function targets(): array { return [[1,'a'],[5,'e'],[9,'j']]; }
    #[DataProvider('targets')]
    public function testRangeAndSelectedAnimal(int $target,string $animal): void
    {
        $process=proc_open([PHP_BINARY,__DIR__.'/../Support/hunt/random_probe.php',(string)$target],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($process);
        $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0,proc_close($process),$err);
        [$bounds,$queries]=json_decode($out,true,512,JSON_THROW_ON_ERROR);
        self::assertSame([1,9],$bounds);
        self::assertCount(1,$queries);
        self::assertStringContainsString('`zver_'.$animal.'`',$queries[0][0]);
        self::assertStringContainsString('patron = patron - 1',$queries[0][0]);
    }
}
