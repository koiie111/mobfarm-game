<?php
declare(strict_types=1);
namespace PetNameProbe;
$GLOBALS['state']=['rubies'=>6001,'name'=>'old']; $GLOBALS['claimed']=false; $GLOBALS['db']=null;
function db_tx(callable $fn): mixed { $state=$GLOBALS['state']; $claim=$GLOBALS['claimed']; try {$v=$fn();} catch (\Throwable $e) {$GLOBALS['state']=$state;$GLOBALS['claimed']=$claim;throw $e;} if ($v===false) {$GLOBALS['state']=$state;$GLOBALS['claimed']=$claim;} return $v; }
function db_row(string $sql,array $args): array { return str_contains($sql,'Grey_Pet')?['id'=>7,'time_corm'=>0,'time_water'=>0]:['rubies'=>$GLOBALS['state']['rubies']]; }
function db_val(string $sql,array $args): int { return $GLOBALS['state']['rubies']>(int)$args[1]?1:0; }
function wallet_spend(int $uid,string $currency,int $cost): bool { $GLOBALS['state']['rubies']-=$cost; return true; }
function db_exec(string $sql,array $args): int { if (($GLOBALS['mode']??'')==='fail') throw new \RuntimeException('SQL failure'); $GLOBALS['state']['name']=$args[0];return 1; }
function mysqli_warning_count(mixed $db): int { return 0; }
$source=file_get_contents(__DIR__.'/../../../inc/lib/pet_economy.php');
$source=str_replace('declare(strict_types=1);','',$source);
eval('namespace PetNameProbe; ?>'.$source);
$GLOBALS['mode']=$argv[1];
$consume=static function (): bool { if ($GLOBALS['claimed']) return false; $GLOBALS['claimed']=true; return true; };
$results=[];
for($i=0;$i<2;$i++) { try { $results[]=pet_economy_action(3,'name',1000,'new',$consume); } catch (\RuntimeException $e) { $results[]='error'; } }
echo json_encode([$GLOBALS['state'],$GLOBALS['claimed'],$results],JSON_THROW_ON_ERROR);
