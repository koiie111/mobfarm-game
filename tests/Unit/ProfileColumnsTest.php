<?php

use PHPUnit\Framework\TestCase;

final class ProfileColumnsTest extends TestCase
{
    public function testProfileRoutesSelectOnlyRequiredFieldsInOneQuery(): void
    {
        $source=<<<'CODE'
$queries=[];
function db_row($sql, $params=[]) {
    global $queries;
    $queries[]=[$sql,$params];
    return ['id'=>$params[0], 'level'=>150, 'nick'=>'Игрок'];
}
require 'inc/routes.php';
foreach (ROUTES_PROFILE_PRIMARY as [$key]) {
    $before=count($queries);
    $result=route_profile_first(ROUTES_PROFILE_PRIMARY, [$key=>'2'], $profile);
    if ($result!==$key || count($queries)!==$before+1 || $profile['id']!==2) exit(1);
}
foreach (ROUTES_TARGET_SECONDARY as [$key]) {
    $before=count($queries);
    $result=route_target_first(ROUTES_TARGET_SECONDARY, [$key=>'2'], ['elysium_open'=>1,'level'=>150], $profile);
    if ($result!==$key || count($queries)!==$before+1) exit(2);
}
foreach ($queries as [$sql,$params]) {
    if (str_contains($sql, '*') || $params!==[2]) exit(3);
}
echo count($queries);
CODE;
        $process=proc_open([PHP_BINARY, '-r', $source], [1=>['pipe','w'], 2=>['pipe','w']], $pipes, dirname(__DIR__, 2));
        self::assertIsResource($process);
        $out=stream_get_contents($pipes[1]);
        $err=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0, proc_close($process), $err);
        self::assertSame('14', $out);
    }
}
