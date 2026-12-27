<?php

declare(strict_types=1);
use PHPUnit\Framework\TestCase;

final class PasekaRenderWarningTest extends TestCase
{
    public function testOrdinaryExpiredAndActivePagesHaveNoWarnings(): void
    {
        foreach (['expired'=>'Три дня работы стоят 3 ключа','active'=>'Работа оплачена','pay_error'=>'У вас не хватает ключей','hive_error'=>'Не удалось купить улей'] as $mode=>$expected) {
            $p=proc_open([PHP_BINARY,__DIR__.'/../Support/paseka/render_probe.php',$mode], [1=>['pipe','w'],2=>['pipe','w']],$pipes);
            self::assertIsResource($p); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]);
            fclose($pipes[1]); fclose($pipes[2]); self::assertSame(0,proc_close($p),$err);
            $result=json_decode($out,true,512,JSON_THROW_ON_ERROR);
            self::assertSame([],$result['warnings'],$mode); self::assertStringContainsString($expected,$result['body']);
        }
    }
}
