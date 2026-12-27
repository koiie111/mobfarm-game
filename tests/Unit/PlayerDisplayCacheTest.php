<?php

use PHPUnit\Framework\TestCase;

final class PlayerDisplayCacheTest extends TestCase
{
    public function testDisplayFunctionsShareOneLookupAndAcceptPrefetchedRows(): void
    {
        $source=<<<'CODE'
$queries=0;
function db_row($sql, $params=[]) {
    global $queries;
    $queries++;
    if ($params[0]===99) return null;
    return ['id'=>$params[0], 'date_last'=>0, 'nick'=>'Игрок', 'color_nick'=>'', 'plat_rol_time'=>time()+60, 'plat_rol'=>'blatnoy', 'status'=>0, 'pol'=>1, 'level'=>2, 'iconka'=>''];
}
require 'inc/functions.php';
$ku=['id'=>1];
$name=nc(2);
ob_start(); on_k(2); $icon=ob_get_clean();
$role=plat_rol(2, 'vhod_v_kh');
$missing=nc(99);
ob_start(); on_k(99); ob_end_clean();
$row=['date_last'=>0, 'nick'=>'Другой', 'color_nick'=>'', 'plat_rol_time'=>0, 'plat_rol'=>'', 'status'=>0, 'pol'=>0, 'level'=>1, 'iconka'=>''];
$prefetched=nc(3, $row);
ob_start(); on_k(3, $row); ob_end_clean();
echo json_encode([$name,$icon,$role,$missing,$prefetched,$queries], JSON_THROW_ON_ERROR);
CODE;
        $process=proc_open([PHP_BINARY, '-r', $source], [1=>['pipe','w'], 2=>['pipe','w']], $pipes, dirname(__DIR__, 2));
        self::assertIsResource($process);
        $out=stream_get_contents($pipes[1]);
        $err=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0, proc_close($process), $err);
        [$name,$icon,$role,$missing,$prefetched,$queries]=json_decode($out, true, 512, JSON_THROW_ON_ERROR);
        self::assertStringContainsString('Игрок', $name);
        self::assertStringContainsString('user_male_offline.png', $icon);
        self::assertTrue($role);
        self::assertStringContainsString('Удалённый игрок', $missing);
        self::assertStringContainsString('Другой', $prefetched);
        self::assertSame(2, $queries);
    }
}
