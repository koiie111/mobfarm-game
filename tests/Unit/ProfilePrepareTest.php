<?php

use PHPUnit\Framework\TestCase;

final class ProfilePrepareTest extends TestCase
{
    public function testRequiresTestDbAndCreatesOnlyOverlayCode(): void
    {
        $dir=sys_get_temp_dir().'/mobfarm-profile-'.bin2hex(random_bytes(8)); mkdir($dir);
        try {
            $run=static function (string $db, string $debug = '1') use ($dir): array {
                $env=array_merge($_ENV, ['DEBUG_PROFILE'=>$debug,'DB_NAME'=>$db]);
                $p=proc_open([PHP_BINARY,__DIR__.'/../../docker/profile-prepare.php',$dir], [1=>['pipe','w'],2=>['pipe','w']], $pipes, null, $env);
                self::assertIsResource($p); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
                return [proc_close($p),$out,$err];
            };
            self::assertNotSame(0,$run('kolhoz')[0]);
            self::assertNotSame(0,$run('kolhoz_test','0')[0]);
            self::assertSame([],array_values(array_diff(scandir($dir),['.','..'])));
            self::assertSame(0,$run('kolhoz_test')[0]);
            self::assertFileExists($dir.'/index.php'); self::assertFileExists($dir.'/db.php');
            self::assertFileExists($dir.'/bootstrap.php'); self::assertFileExists($dir.'/dispatch.php');
            self::assertStringContainsString('ProfileRuntime::enable()',file_get_contents($dir.'/bootstrap.php'));
            self::assertStringNotContainsString('$GLOBALS',file_get_contents($dir.'/index.php'));
            self::assertStringNotContainsString('$GLOBALS',file_get_contents($dir.'/db.php'));
            self::assertNotSame(0,$run('kolhoz_test')[0]);
        } finally {
            foreach (['index.php','db.php','bootstrap.php','dispatch.php'] as $name) if (is_file($dir.'/'.$name)) unlink($dir.'/'.$name);
            rmdir($dir);
        }
    }
}
