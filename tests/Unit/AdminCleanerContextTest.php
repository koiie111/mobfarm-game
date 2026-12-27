<?php
final class AdminCleanerContextTest extends \PHPUnit\Framework\TestCase
{
    public function testMissingContextStopsAfterAuthorizationWithoutDatabaseAccess(): void
    {
        $cmd=escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../Support/admin_cleaner/missing_context.php');
        exec($cmd.' 2>&1',$output,$status);
        self::assertSame(0,$status,implode("\n",$output));
        self::assertSame(['checked'=>true,'status'=>404],json_decode(implode("\n",$output),true,512,JSON_THROW_ON_ERROR));
    }
}
