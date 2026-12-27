<?php
// Синтетические данные и имитация rollback без подключения к БД.
final class PlaceProbe { public static array $state=[]; public static bool $fail=false; }
function db_val(string $sql,array $params=[]): mixed {
    if (str_contains($sql,'kolhoz_collective_user')) return PlaceProbe::$state['role'] === 1 ? 1 : null;
    return 1;
}
function db_tx(callable $callback): mixed {
    $before=PlaceProbe::$state;
    try { $result=$callback(); } catch (Throwable $e) { PlaceProbe::$state=$before; throw $e; }
    if ($result===false) PlaceProbe::$state=$before;
    return $result;
}
function action_token_consume_tx(int $uid,string $scope,mixed $token): bool {
    if ($token!=='valid' || PlaceProbe::$state['claimed']) { http_response_code(409); return false; }
    PlaceProbe::$state['claimed']=true; return true;
}
function ct_wallet_spend(int $id,string $currency,int $amount): bool {
    if (PlaceProbe::$state['money']<$amount) return false;
    PlaceProbe::$state['money']-=$amount; return true;
}
function db_exec(string $sql,array $params=[]): int {
    if (PlaceProbe::$fail) throw new RuntimeException('synthetic failure');
    PlaceProbe::$state['places']++; return 1;
}
require __DIR__ . '/../../../inc/lib/hangar_place.php';
$initial=['role'=>1,'money'=>2000000,'places'=>0,'claimed'=>false];
PlaceProbe::$state=$initial; http_response_code(200);
$first=hangar_place_buy(3,1,100,'valid'); $second=hangar_place_buy(3,1,100,'valid');
$out=[[$first,$second,http_response_code(),PlaceProbe::$state]];
PlaceProbe::$state=$initial; PlaceProbe::$fail=true; http_response_code(200);
try { hangar_place_buy(3,1,100,'valid'); } catch (RuntimeException $e) {}
$out[]=PlaceProbe::$state;
PlaceProbe::$state=$initial; PlaceProbe::$state['role']=7; PlaceProbe::$fail=false;
$out[]=[hangar_place_buy(3,1,100,'valid'),PlaceProbe::$state];
echo json_encode($out,JSON_THROW_ON_ERROR);
