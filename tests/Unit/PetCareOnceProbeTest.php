<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
final class PetCareOnceProbeTest extends TestCase
{
    public function testReplayAfterCooldownAndRollback(): void
    {
        foreach (['corm'=>200,'water'=>100] as $action=>$reward) foreach (['ok','fail'] as $mode) {
            $p=proc_open([PHP_BINARY,__DIR__.'/../Support/pet/care_once_probe.php',$action,$mode],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
            self::assertIsResource($p);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);self::assertSame(0,proc_close($p),$err);
            [$state,$claimed,$results]=json_decode($out,true,512,JSON_THROW_ON_ERROR);
            self::assertSame($mode==='ok'?15001:20001,$state['rubies']);
            self::assertSame($mode==='ok'?$reward:0,$state['rating']);
            self::assertSame($mode==='ok'?13600:0,$state['time_'.$action]);
            self::assertSame($mode==='ok',$claimed);
            self::assertSame($mode==='ok'?['exit','exit']:['error','error'],$results);
        }
    }
}
