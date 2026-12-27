<?php
declare(strict_types=1);
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MinigameRandomProbeTest extends TestCase
{
    public static function scenarios(): array
    {
        $cases=[];
        foreach (['rib'=>['cherv',4],'vegetable'=>['puly',5],'maze'=>['pulym',4]] as $game=>[$field,$max]) {
            $cases[]=[$game,'win',[[1,$max],[0,5]],[3,$field,5,-1]];
            $cases[]=[$game,'find',[[1,$max],[0,1]],[3,$field,0,1]];
            $cases[]=[$game,'loss',[[1,$max]],[3,$field,-1,-1]];
        }
        return $cases;
    }

    #[DataProvider('scenarios')]
    public function testBoundsAndEffects(string $game, string $mode, array $bounds, array $effect): void
    {
        $process=proc_open([PHP_BINARY,__DIR__.'/../Support/minigame/random_probe.php',$game,$mode], [1=>['pipe','w'],2=>['pipe','w']], $pipes);
        self::assertIsResource($process);
        $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0,proc_close($process),$err);
        self::assertSame([$bounds,$effect],json_decode($out,true,512,JSON_THROW_ON_ERROR));
    }
}
