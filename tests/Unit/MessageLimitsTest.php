<?php

final class MessageLimitsTest extends \PHPUnit\Framework\TestCase
{
    public function testBroadcastUsesConfiguredLimitAndPreservesExistingDefault(): void
    {
        foreach (['limit_ok'=>1,'limit_long'=>0,'default_ok'=>1,'default_long'=>0] as $mode=>$expected) {
            $cmd=escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../Support/config/broadcast.php').' '.escapeshellarg($mode);
            exec($cmd,$output,$status); self::assertSame(0,$status);
            $result=json_decode(implode("\n",$output),true,512,JSON_THROW_ON_ERROR); $output=[];
            self::assertSame($expected,$result['sends']);
            if (!$expected) self::assertNotNull($result['error']);
        }
    }
}
