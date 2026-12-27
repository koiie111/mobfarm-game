<?php
declare(strict_types=1);
namespace OrderRandomProbe;
function rand(int $min,int $max): never { throw new \RuntimeException('Legacy generator called'); }
function random_int(int $min,int $max): int { $GLOBALS['bounds'][]=[$min,$max]; return array_shift($GLOBALS['draws']); }
function db_query(string $sql): string { $GLOBALS['queries'][]=$sql; return $sql; }
function db_row(string $sql, array $params): array {
    if (!str_contains($sql, farm_available_sql()) || $params !== [1]) throw new \RuntimeException('Неверный фильтр семян');
    return ['id'=>2];
}
function db_insert_id(): int { return 55; }
function db_fetch_array(string $sql): array|false {
    if (str_contains($sql, "`active` = '1'")) return ++$GLOBALS['activeReads']===1 ? false : ['id'=>44, 'time'=>500000];
    if (str_contains($sql, "`active` = '0'")) return ['id_plant'=>1];
    if (str_contains($sql, 'FROM `kolhoz_plant`')) return ['id'=>2];
    if (str_contains($sql, 'FROM `kolhoz_collective_comp`')) return ['id'=>55];
    return false;
}
$source=file_get_contents(__DIR__.'/../../../inc/tick/state_order.php');
$source=str_replace('declare(strict_types=1);','',$source);
$source=str_replace('__DIR__',var_export(dirname(__DIR__,3).'/inc/tick',true),$source);
eval('namespace OrderRandomProbe; ?>'.$source);
$GLOBALS['bounds']=[]; $GLOBALS['draws']=[(int)$argv[1],9]; $GLOBALS['queries']=[]; $GLOBALS['activeReads']=0;
tick_state_order(1000);
$created=array_values(array_filter($GLOBALS['queries'],static fn(string $sql): bool => str_starts_with($sql,'INSERT INTO `kolhoz_collective_gos`')));
echo json_encode([$GLOBALS['bounds'],$created],JSON_THROW_ON_ERROR);
