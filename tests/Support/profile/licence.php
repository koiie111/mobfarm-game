<?php
declare(strict_types=1);
namespace LicenceHarness;
$GLOBALS['state']=['money'=>3000,'rtime'=>0,'transactions'=>0];
function csrf_check(): void {}
function db_tx(callable $fn): mixed { $GLOBALS['state']['transactions']++;return $fn(); }
function db_row(string $sql,array $params=[]): array { return ['rtime'=>$GLOBALS['state']['rtime']]; }
function wallet_spend(int $uid,string $currency,int $amount): bool { $GLOBALS['state']['money']-=$amount;return true; }
function db_exec(string $sql,array $params=[]): int { $GLOBALS['state']['rtime']=$params[0];return 1; }
function wallet_refresh(array &$ku): void {}
$ku=['id'=>3];http_response_code(200);ob_start();
register_shutdown_function(static function (): void { ob_end_clean();echo json_encode([http_response_code(),$GLOBALS['state']],JSON_THROW_ON_ERROR); });
$source=file_get_contents(__DIR__.'/../../../inc/licen.php');
eval('namespace LicenceHarness; ?>'.$source);
