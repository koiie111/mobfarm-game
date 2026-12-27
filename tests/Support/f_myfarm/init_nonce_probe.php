<?php
declare(strict_types=1);
namespace PondInitProbe;
$GLOBALS['state']=['count'=>(int)$argv[2],'rubies'=>100]; $GLOBALS['claimed']=false;
$GLOBALS['db']=null; $_SESSION=[]; $ku=['id'=>3,'level'=>30,'rubies'=>100];
function csrf_check(): void {}
function csrf_q(): string { return '&t=csrf'; }
function action_token_issue(int $uid,string $scope): string { return 'token'; }
function action_token_consume_tx(int $uid,string $scope,mixed $token): bool { if ($GLOBALS['claimed'] || $token!=='token') { http_response_code(409); return false; } $GLOBALS['claimed']=true; return true; }
function db_tx(callable $fn): mixed { $state=$GLOBALS['state'];$claim=$GLOBALS['claimed'];try {$v=$fn();} catch (\Throwable $e) {$GLOBALS['state']=$state;$GLOBALS['claimed']=$claim;throw $e;} if ($v===false) {$GLOBALS['state']=$state;$GLOBALS['claimed']=$claim;} return $v; }
function db_val(string $sql,array $args=[]): int { return str_contains($sql,'COUNT')?$GLOBALS['state']['count']:3; }
function db_result(mixed $query,int $row=0): int { return $GLOBALS['state']['count']; }
function db_querll(string $sql,array $params=[]): string { return $sql; }
function db_exec(string $sql,array $params=[]): int { if(str_contains($sql,'VALUES')) {$n=count($params);$GLOBALS['state']['count']+=$n;return $n;} $GLOBALS['state']['count']++;return 1; }
function mysqli_warning_count(mixed $db): int { return 0; }
function cpg(int $count): int { $GLOBALS['pricedCount']=$count; return 10; }
function wallet_spend(int $uid,string $currency,int $amount): bool { if ($GLOBALS['state']['rubies']<$amount) return false; $GLOBALS['state']['rubies']-=$amount;return true; }
function wallet_refresh(array &$ku): void { $ku['rubies']=$GLOBALS['state']['rubies']; }
function no_rubies(int|float $amount): void {}
$helper=__DIR__.'/../../../inc/lib/pond_initialization.php';
if (is_file($helper)) { $code=file_get_contents($helper);$code=str_replace('declare(strict_types=1);','',$code);eval('namespace PondInitProbe; ?>'.$code); }
$mode=$argv[1]; $GLOBALS['pricedCount']=null;
if ($mode==='low') { $GLOBALS['state']['rubies']=1; $ku['rubies']=1; }
if ($mode==='init' || $mode==='compound') {
    $_GET=$mode==='compound'?['f_myfarm'=>'','new_ground'=>1,'ok'=>1,'harvest'=>1]:['f_myfarm'=>''];
    $source=file_get_contents(__DIR__.'/../../../inc/f_myfarm.php');
    $source=substr($source,0,strpos($source,"if(\$ku['level']<2)"));
    $source=preg_replace('/require_once[^;]+;/', '', $source);
    eval('namespace PondInitProbe; ?>'.$source);
} else {
    $_GET=['new_ground'=>1,'ok'=>1,'once'=>'token'];
    $source=file_get_contents(__DIR__.'/../../../inc/f_myfarm/new_ground.php');
    require_once dirname(__DIR__).'/bed_source.php';
    $helper=file_get_contents(__DIR__.'/../../../inc/lib/manual_ground_purchase.php');
    eval('namespace PondInitProbe; ?>'.str_replace('declare(strict_types=1);','',$helper));
    $source=test_bed_source($source, 'purchase');
    eval('namespace PondInitProbe; ?>'.substr($source, 0, strrpos($source,'<?php')));
    $source=substr($source,strrpos($source,'<?php'));
    $source=preg_replace('/require_once[^;]+;/', '', $source);
    ob_start();
    eval('namespace PondInitProbe; ?>'.$source);
    if ($mode==='repeat') { $GLOBALS['state']['count']=1; http_response_code(200); eval('namespace PondInitProbe; ?>'.$source); }
    ob_end_clean();
}
echo json_encode([$GLOBALS['state'],$GLOBALS['pricedCount'],http_response_code()],JSON_THROW_ON_ERROR);
