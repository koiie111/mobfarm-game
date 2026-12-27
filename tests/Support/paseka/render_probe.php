<?php
namespace PasekaRenderProbe {
    final class Stop extends \Exception {}
    function csrf_check(): void {}
    function paseka_pay(int $uid,int $time,mixed $token): bool { return false; }
    function paseka_buy_hive(int $uid,int $time,mixed $token): bool { return false; }
    function action_token_issue(int $uid,string $scope): string { return 'synthetic'; }
    function csrf_q(): string { return '&t=synthetic'; }
    function db_query(string $sql): bool { return true; }
    function db_affected_rows(): int { return 1; }
    function db_fetch_assoc(mixed $result): false { return false; }
    function db_result(mixed $result,int $row=0): int { return 1; }
    function time_left(mixed $seconds): string { return 'время'; }
    error_reporting(E_ALL);
    $mode=$argv[1] ?? '';
    $ku=['id'=>3,'level'=>30,'paseka_time'=>in_array($mode,['active','hive_error'],true)?time()+3600:0,'zkl'=>5,'med'=>0];
    $_GET=match ($mode) { 'pay_error'=>['payment_alm'=>'','once'=>'x'], 'hive_error'=>['new_belt'=>'','once'=>'x'], default=>[] }; $warnings=[];
    set_error_handler(static function (int $severity,string $message) use (&$warnings): bool {
        $warnings[]=$message; return true;
    });
    $source=file_get_contents(__DIR__.'/../../../inc/paseka.php');
    $source=str_replace(["require_once 'inc/lib/paseka.php';", "require_once 'inc/lib/action_token.php';", "include_once('inc/foot.php');"], ['', '', 'throw new Stop();'], $source);
    ob_start();
    try { eval('namespace PasekaRenderProbe; ?>'.$source); } catch (Stop $e) {}
    $body=ob_get_clean(); restore_error_handler();
    echo json_encode(['warnings'=>$warnings,'body'=>$body],JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
}
