<?php
declare(strict_types=1);
namespace DayRandomProbe;
function rand(int $min,int $max): never { throw new \RuntimeException('Legacy generator called'); }
function random_int(int $min,int $max): int { $GLOBALS['bounds']=[$min,$max]; return (int)$GLOBALS['draw']; }
function db_querll(string $sql): bool { $GLOBALS['writes'][]=$sql; return true; }
$source=file_get_contents(__DIR__.'/../../../inc/tick/double_experience.php');
$source=str_replace('declare(strict_types=1);','',$source);
eval('namespace DayRandomProbe; ?>'.$source);
$GLOBALS['draw']=$argv[1]; $GLOBALS['writes']=[];
$user=['id'=>3,'expdouble'=>null]; tick_double_experience($user);
echo json_encode([$GLOBALS['bounds'],$user['expdouble'],count($GLOBALS['writes'])],JSON_THROW_ON_ERROR);
