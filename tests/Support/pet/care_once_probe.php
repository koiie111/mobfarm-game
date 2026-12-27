<?php
declare(strict_types=1);
namespace PetCareProbe;
$GLOBALS['state']=['rubies'=>20001,'rating'=>0,'time_corm'=>0,'time_water'=>0];
$GLOBALS['claimed']=false; $GLOBALS['db']=null;
function db_tx(callable $fn): mixed { $state=$GLOBALS['state'];$claim=$GLOBALS['claimed'];try {$v=$fn();} catch (\Throwable $e) {$GLOBALS['state']=$state;$GLOBALS['claimed']=$claim;throw $e;} if ($v===false) {$GLOBALS['state']=$state;$GLOBALS['claimed']=$claim;} return $v; }
function db_row(string $sql,array $args): array { return str_contains($sql,'Grey_Pet')?['id'=>7,'time_corm'=>$GLOBALS['state']['time_corm'],'time_water'=>$GLOBALS['state']['time_water']]:['rubies'=>$GLOBALS['state']['rubies']]; }
function db_val(string $sql,array $args): int { return $GLOBALS['state']['rubies']>(int)$args[1]?1:0; }
function wallet_spend(int $uid,string $currency,int $cost): bool { $GLOBALS['state']['rubies']-=$cost;return true; }
function db_exec(string $sql,array $args): int { if (($GLOBALS['mode']??'')==='fail') throw new \RuntimeException('SQL failure');$field=str_contains($sql,'time_corm')?'time_corm':'time_water';$GLOBALS['state'][$field]=$args[0];$GLOBALS['state']['rating']+=$args[1];return 1; }
function mysqli_warning_count(mixed $db): int { return 0; }
function db_querll(string $sql): string { return $sql; }
function db_fetch_array(string $sql): array|false { if (str_contains($sql,'Zags')) return false;return ['id_user'=>3,'id_pet'=>1,'name'=>'test','brak'=>0,'cubok'=>0,'corm'=>1,'water'=>1,'time_corm'=>$GLOBALS['state']['time_corm'],'time_water'=>$GLOBALS['state']['time_water'],'rating'=>$GLOBALS['state']['rating']]; }
function csrf_check(): void {}
function csrf_q(): string { return '&t=csrf'; }
function action_token_issue(int $uid,string $scope): string { return 'token'; }
function action_token_consume_tx(int $uid,string $scope,mixed $token): bool { if ($GLOBALS['claimed'] || $token!=='token') { http_response_code(409);return false; }$GLOBALS['claimed']=true;return true; }
function file_exists(string $path): bool { return false; }
function time_left(int $time): string { return (string)$time; }
$source=file_get_contents(__DIR__.'/../../../inc/lib/pet_economy.php');$source=str_replace('declare(strict_types=1);','',$source);eval('namespace PetCareProbe; ?>'.$source);
$source=file_get_contents(__DIR__.'/../../../inc/Pet/index.php');$source=preg_replace('/require_once[^;]+;/', '', $source);$source=str_replace("include_once 'inc/foot.php';",'', $source);$source=str_replace('exit;', 'throw new \\RuntimeException("probe exit");', $source);
$action=$argv[1];$GLOBALS['mode']=$argv[2];$ku=['id'=>3];$_SESSION=[];$_POST=[];$_GET=[$action=>1,'once'=>'token'];
$results=[];ob_start();
for($i=0;$i<2;$i++) { $time=10000+$i*3601;http_response_code(200);try {eval('namespace PetCareProbe; ?>'.$source);$results[]='returned';}catch (\RuntimeException $e) {$results[]=$e->getMessage()==='probe exit'?'exit':'error';} }
ob_end_clean();echo json_encode([$GLOBALS['state'],$GLOBALS['claimed'],$results],JSON_THROW_ON_ERROR);
