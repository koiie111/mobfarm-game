<?php
declare(strict_types=1);
namespace ArenaRedirectProbe;
class Stop extends \RuntimeException {}
function clear_arena(): void {}
function db_query(string $sql): string { $GLOBALS['queries'][]=$sql; return $sql; }
function db_fetch_array(string $sql): array|false {
    if ($GLOBALS['side']==='opponent' && str_contains($sql, '`oponent`')) return ['oponent'=>'test'];
    if ($GLOBALS['side']==='leader' && str_contains($sql, '`lider`')) return ['lider'=>'test'];
    return false;
}
$ku=['id'=>3,'nick'=>'test']; $_GET=['ok'=>1]; $_POST=[];
$GLOBALS['queries']=[]; $GLOBALS['side']=$argv[2];
$source=file_get_contents(__DIR__.'/../../../inc/arena/'.$argv[1].'.php');
$source=preg_replace('/require_once[^;]+;/', '', $source);
$source=str_replace('exit;', 'throw new \\ArenaRedirectProbe\\Stop();', $source);
http_response_code(200); ob_start();
try { eval('namespace ArenaRedirectProbe; ?>'.$source); } catch (Stop $e) {}
ob_end_clean();
echo json_encode([http_response_code(),$GLOBALS['queries']],JSON_THROW_ON_ERROR);
