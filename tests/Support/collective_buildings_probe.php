<?php
// Синтетическая проверка границ транзакции без БД и данных игроков.
final class BuildingProbe { public static array $state=[]; public static bool $fail=false; }
function db_val(string $sql, array $params=[]): mixed { return 1; }
function db_row(string $sql, array $params=[]): ?array {
    if (str_contains($sql,'kolhoz_collective_user')) return ['status'=>BuildingProbe::$state['status']];
    return ['id'=>1,'soil'=>BuildingProbe::$state['soil']];
}
function db_tx(callable $callback): mixed {
    $before=BuildingProbe::$state;
    try { $result=$callback(); } catch (Throwable $e) { BuildingProbe::$state=$before; throw $e; }
    if ($result===false) BuildingProbe::$state=$before;
    return $result;
}
function action_token_consume_tx(int $uid,string $scope,mixed $token): bool {
    if ($token!=='valid' || BuildingProbe::$state['claimed']) { http_response_code(409); return false; }
    BuildingProbe::$state['claimed']=true; return true;
}
function ct_wallet_spend(int $id,string $currency,int $amount): bool {
    if (BuildingProbe::$state['rubies']<$amount) return false;
    BuildingProbe::$state['rubies']-=$amount; return true;
}
function ct_wallet_add(int $id,string $currency,int $amount): void { BuildingProbe::$state['rating']+=$amount; }
function db_exec(string $sql,array $params=[]): int {
    if (BuildingProbe::$fail) throw new RuntimeException('synthetic failure');
    BuildingProbe::$state['soil']++; return 1;
}
require __DIR__ . '/../../inc/lib/collective_buildings.php';
$initial=['soil'=>0,'rubies'=>20000,'rating'=>0,'status'=>1,'claimed'=>false];
BuildingProbe::$state=$initial; http_response_code(200);
$first=collective_building_upgrade(3,1,'soil','valid');
$second=collective_building_upgrade(3,1,'soil','valid');
$out=[[$first,$second,http_response_code(),BuildingProbe::$state]];
BuildingProbe::$state=$initial; BuildingProbe::$fail=true; http_response_code(200);
try { collective_building_upgrade(3,1,'soil','valid'); } catch (RuntimeException $e) {}
$out[]=BuildingProbe::$state;
BuildingProbe::$state=$initial; BuildingProbe::$state['status']=7; BuildingProbe::$fail=false; http_response_code(200);
$out[]=[collective_building_upgrade(3,1,'soil','valid'),BuildingProbe::$state];
echo json_encode($out, JSON_THROW_ON_ERROR);
