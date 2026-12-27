<?php
declare(strict_types=1);
namespace IconProbe;

$GLOBALS['state']=['id'=>3, 'level'=>20, 'rubies'=>5000, 'iconka'=>2];
$GLOBALS['claimed']=false;
$GLOBALS['failUpdate']=str_ends_with($argv[1], '_failure');
function csrf_check(): void {}
function csrf_q(): string { return '&t=test'; }
function action_token_issue(int $uid, string $scope): string { return 'token'; }
function action_token_consume_tx(int $uid, string $scope, mixed $token): bool
{
    if ($token !== 'token' || $GLOBALS['claimed']) { http_response_code(409); return false; }
    $GLOBALS['claimed']=true;
    return true;
}
function db_tx(callable $operation): mixed
{
    $state=$GLOBALS['state']; $claimed=$GLOBALS['claimed'];
    try { $result=$operation(); } catch (\Throwable $e) { $GLOBALS['state']=$state; $GLOBALS['claimed']=$claimed; throw $e; }
    if ($result === false) { $GLOBALS['state']=$state; $GLOBALS['claimed']=$claimed; }
    return $result;
}
function db_row(string $query, array $params = []): ?array { return $GLOBALS['state']; }
function wallet_spend(int $uid, string $currency, int $amount): bool
{
    if ($GLOBALS['state']['rubies'] < $amount) return false;
    $GLOBALS['state']['rubies'] -= $amount;
    return true;
}
function wallet_refresh(array &$ku): void { $ku=$GLOBALS['state']; }
function db_exec(string $query, array $params = []): int
{
    if ($GLOBALS['failUpdate']) throw new \RuntimeException('synthetic SQL failure');
    $GLOBALS['state']['iconka']=$params[0];
    return 1;
}
function err_game(string $message): void {}
$ku=$GLOBALS['state']; $_SESSION=[];
$clean=str_starts_with($argv[1], 'clean');
$_GET=$clean ? ['clean'=>'1','once'=>'token'] : ['sell'=>'1','ok'=>'1','once'=>'token'];
$helper=__DIR__.'/../../../inc/lib/icon_economy.php';
if (is_file($helper)) {
    $code=file_get_contents($helper);
    $code=preg_replace('/require_once[^;]+;/', '', $code);
    $code=str_replace('declare(strict_types=1);', '', $code);
    eval('namespace IconProbe; ?>'.$code);
}
$code=file_get_contents(__DIR__.'/../../../inc/iconka.php');
$code=preg_replace('/require_once[^;]+;/', '', $code);
$code=str_replace('exit;', 'throw new \\RuntimeException("probe exit");', $code);
ob_start();
for ($attempt=0; $attempt<(str_ends_with($argv[1], '_repeat') ? 2 : 1); ++$attempt) {
    try { eval('namespace IconProbe; ?>'.$code); } catch (\Throwable $e) { /* результат проверяется вызывающим тестом */ }
}
ob_end_clean();
echo json_encode($GLOBALS['state'], JSON_THROW_ON_ERROR);
