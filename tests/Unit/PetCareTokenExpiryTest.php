<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
final class PetCareTokenExpiryTest extends TestCase
{
    public function testBothCareScopesExpireAfterTenMinutes(): void
    {
        $p=proc_open([PHP_BINARY,__DIR__.'/../Support/pet/care_expiry_probe.php'],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($p);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
        self::assertSame(0,proc_close($p),$err);
        self::assertSame([[true,true,false,409],[true,true,false,409]],json_decode($out,true,512,JSON_THROW_ON_ERROR));
    }
}
