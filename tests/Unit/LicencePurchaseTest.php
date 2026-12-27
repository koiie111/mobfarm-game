<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
final class LicencePurchaseTest extends TestCase
{
    public function testUnavailableLicenceCannotChargeOrOpenTransaction(): void
    {
        $p=proc_open([PHP_BINARY,__DIR__.'/../Support/profile/licence.php'],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($p);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
        self::assertSame(0,proc_close($p),$err);
        self::assertSame([404,['money'=>3000,'rtime'=>0,'transactions'=>0]],json_decode($out,true,512,JSON_THROW_ON_ERROR));
    }
}
