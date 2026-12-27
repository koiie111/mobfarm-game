<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
final class PetNameOnceProbeTest extends TestCase
{
    public function testRepeatAndRollback(): void
    {
        foreach (['ok'=>[['rubies'=>5001,'name'=>'new'],true,[true,false]],'fail'=>[['rubies'=>6001,'name'=>'old'],false,['error','error']]] as $mode=>$expected) {
            $process=proc_open([PHP_BINARY,__DIR__.'/../Support/pet/name_once_probe.php',$mode],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
            self::assertIsResource($process); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
            self::assertSame(0,proc_close($process),$err); self::assertSame($expected,json_decode($out,true,512,JSON_THROW_ON_ERROR));
        }
    }
}
