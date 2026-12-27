<?php
declare(strict_types=1);
namespace HarvestRandomProbe;
function csrf_check(): void {}
function rand(int $min,int $max): never { throw new \RuntimeException('Legacy generator called'); }
function random_int(int $min,int $max): int { $GLOBALS['bounds']=[$min,$max]; return (int)$GLOBALS['draw']; }
function db_val(string $sql,array $params=[]): int { return 1; }
function db_querll(string $sql): string { return $sql; }
function db_result(string $sql,int $row): int { return 1; }
function passgen(): string { return 'test'; }
function manual_farm_harvest(mixed ...$args): array { $GLOBALS['diamond']=$args[6]; return [true,10]; }
$all=$argv[1]==='all'; $GLOBALS['draw']=$argv[2];
$ku=['id'=>3,'harvester'=>1]; $time=1000; $_SESSION=[];
$_GET=$all ? ['myfarm'=>1,'harvest_all'=>1] : ['myfarm'=>1,'harvest'=>1];
$source=file_get_contents(__DIR__.'/../../../inc/'.($all?'harvest_all.php':'harvest.php'));
require_once dirname(__DIR__).'/bed_source.php';
$source=test_bed_source($source, 'harvest');
$source=str_replace('exit;', 'throw new \\RuntimeException("probe exit");', $source);
try { eval('namespace HarvestRandomProbe; ?>'.$source); } catch (\RuntimeException $e) { if ($e->getMessage()!=='probe exit') throw $e; }
echo json_encode([$GLOBALS['bounds'],$GLOBALS['diamond'],$_SESSION['harvest']],JSON_THROW_ON_ERROR);
