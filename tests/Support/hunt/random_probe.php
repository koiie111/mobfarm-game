<?php
declare(strict_types=1);
namespace HuntRandomProbe;
function csrf_check(): void {}
function csrf_field(): string { return ''; }
function csrf_q(): string { return ''; }
function rand(int $min,int $max): never { throw new \RuntimeException('Legacy generator called'); }
function random_int(int $min,int $max): int {
    $GLOBALS['bounds']=[$min,$max];
    return (int)$GLOBALS['target'];
}
function db_tx(callable $callback): mixed { return $callback(); }
function db_val(string $sql, array $params=[]): int { return 3; }
function db_row(string $sql, array $params=[]): array { return ['patron'=>5,'lok'=>1,'time'=>0]; }
function db_exec(string $sql, array $params=[]): int { $GLOBALS['queries'][]=[$sql,$params]; return 1; }
function http_response_code(?int $code=null): int { return $code ?? 200; }
function action_token_consume_tx(int $uid, string $scope, mixed $token): bool { return true; }
function action_token_issue(int $uid, string $scope): string { return 'token'; }
$GLOBALS['target']=$argv[1]; $GLOBALS['queries']=[]; $ku=['id'=>3];
$source=file_get_contents(__DIR__.'/../../../inc/oxota/ok.php');
$source=str_replace("include_once 'inc/foot.php';", '', $source);
ob_start(); eval('namespace HuntRandomProbe; ?>'.$source); ob_end_clean();
echo json_encode([$GLOBALS['bounds'],$GLOBALS['queries']],JSON_THROW_ON_ERROR);
