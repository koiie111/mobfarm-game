<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class AdminCollectiveAddTest extends TestCase
{
    public function testAddRefusesBeforeSqlAndUpload(): void
    {
        $process=proc_open([PHP_BINARY, __DIR__ . '/../Support/admin_collective/add_probe.php'],
            [1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($process);
        $output=stream_get_contents($pipes[1]); $error=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0,proc_close($process),$error);
        self::assertSame(['status'=>404,'sql_writes'=>0,'uploads'=>0,'user_table'=>false,'target_exists'=>false,'body'=>true],
            json_decode($output,true,512,JSON_THROW_ON_ERROR));
    }
}
