<?php
namespace FlowerQuotaProbe {
    final class State { public static array $ct=[]; public static bool $claimed=false; }
    function csrf_check(): void {}
    function csrf_q(): string { return '&t=test'; }
    function hsc($value): string { return (string)$value; }
    function action_token_issue(int $uid,string $scope): string { return 'valid'; }
    function action_token_consume_tx(int $uid,string $scope,mixed $token): bool { State::$claimed=true; return true; }
    function db_val(string $sql,array $params=[]): mixed { return 1; }
    function db_row(string $sql,array $params=[]): ?array {
        return str_contains($sql,'kolhoz_collective_user') ? ['status'=>1] : State::$ct;
    }
    function db_tx(callable $callback): mixed {
        $before=State::$ct; $claimed=State::$claimed;
        try { $result=$callback(); } catch (\Throwable $e) { State::$ct=$before; State::$claimed=$claimed; throw $e; }
        if ($result===false) { State::$ct=$before; State::$claimed=$claimed; }
        return $result;
    }
    function ct_wallet_spend(int $id,string $currency,int $amount): bool { State::$ct[$currency]-=$amount; return true; }
    function ct_wallet_add(int $id,string $currency,int $amount): void { State::$ct[$currency]+=$amount; }
    function ct_wallet_sync_snapshot(int $id,string $currency): void {}
    function db_exec(string $sql,array $params=[]): int { State::$ct['time_obmen']=$params[0]; return 1; }
    $time=1800000000; $interval=864;
    State::$ct=['id'=>1,'name'=>'test','flowerbed'=>'1','level'=>10,'time_obmen'=>$time-3*$interval,'money'=>1000000,'rubies'=>100];
    $ct=State::$ct; $mc=State::$ct; $mcu=['status'=>1]; $ku=['id'=>3];
    $_GET=['convert'=>'50','once'=>'valid'];
    $source=file_get_contents(__DIR__.'/../../../inc/flowerbed_ct.php');
    $source=str_replace(["require_once 'inc/lib/action_token.php';", "include_once 'inc/foot.php';"], '', $source);
    ob_start(); eval('namespace FlowerQuotaProbe; ?>'.$source); ob_end_clean();
    echo json_encode(['ct'=>State::$ct,'claimed'=>State::$claimed,'available'=>3],JSON_THROW_ON_ERROR);
}
