<?php
// Анонимная проверка контрактов блокировок без подключения к БД.
final class GosProbe { public static array $rows = []; public static int $queries = 0; public static int $depth = 1; }
function &db_tx_state(): array { static $state = ['depth'=>1]; $state['depth']=GosProbe::$depth; return $state; }
function db_row(string $sql, array $params = []): ?array { GosProbe::$queries++; return array_shift(GosProbe::$rows); }
require_once __DIR__ . '/../../inc/lib/collective_gos.php';
$out=[];
foreach ([[null], [['id'=>4],null], [['id'=>4],['id'=>1]]] as $rows) {
    GosProbe::$queries=0; GosProbe::$rows=$rows;
    try { collective_gos_lock(3,4); $result='ok'; } catch (RuntimeException $e) { $result='fail'; }
    $out[]=[$result,GosProbe::$queries];
}
GosProbe::$depth=0; GosProbe::$queries=0;
try { collective_gos_lock(3,4); $result='ok'; } catch (RuntimeException $e) { $result='fail'; }
$out[]=[$result,GosProbe::$queries];
echo json_encode($out, JSON_THROW_ON_ERROR);
