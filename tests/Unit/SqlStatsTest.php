<?php

use PHPUnit\Framework\TestCase;

final class SqlStatsTest extends TestCase
{
    public function testDebugSqlIsOptInAndRecordsNoSqlOrParameters(): void
    {
        $source = <<<'CODE'
putenv('DEBUG_SQL');
require 'inc/lib/sql_stats.php';
db_query_stats_record(0.012345);
$disabled = db_query_stats();
putenv('DEBUG_SQL=1');
db_query_stats_record(0.006789);
$enabled = db_query_stats();
echo json_encode([$disabled, $enabled], JSON_THROW_ON_ERROR);
CODE;
        $proc=proc_open([PHP_BINARY, '-r', $source], [1=>['pipe','w'],2=>['pipe','w']], $pipes, dirname(__DIR__,2));
        $this->assertIsResource($proc);
        $out=stream_get_contents($pipes[1]);
        $err=stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $this->assertSame(0, proc_close($proc), $err);
        [$disabled,$enabled]=json_decode($out,true,512,JSON_THROW_ON_ERROR);
        $this->assertSame([], $disabled['log']);
        $this->assertCount(1, $enabled['log']);
        $this->assertSame(2, $enabled['number']);
        $this->assertStringNotContainsString('SELECT', $out);
        $this->assertStringNotContainsString('secret', $out);
        $this->assertStringNotContainsString('parameter', $out);
    }
}
