<?php
declare(strict_types=1);
namespace PetRedirectProbe;
class Stop extends \RuntimeException {}
function csrf_check(): void { $GLOBALS['csrf']++; }
function csrf_q(): string { return '&t=csrf'; }
function action_token_issue(int $uid,string $scope): string { $GLOBALS['issued']++;return 'token'; }
function db_querll(string $sql): string { return $sql; }
function db_query(string $sql): bool { $GLOBALS['writes'][]=['sql'=>$sql,'args'=>[]];return true; }
function db_exec(string $sql,array $args=[]): int { $GLOBALS['writes'][]=['sql'=>$sql,'args'=>$args];return 1; }
function db_fetch_array(string $sql): array {
    if (str_contains($sql,'Grey_Pet_Zags')) return ['id_user'=>3,'komu'=>3,'kto'=>4];
    return ['id_user'=>3,'id_pet'=>1,'name'=>'test','brak'=>4,'cubok'=>0,'corm'=>1,'water'=>1,'time_corm'=>0,'time_water'=>0,'rating'=>0];
}
function nc(int $uid): string { return 'user'; }
function file_exists(string $path): bool { return false; }
function time_left(int $value): string { return (string)$value; }
$ku=['id'=>3];$time=1000;$_SESSION=[];$_POST=[];$_GET=[$argv[1]=>1];
$GLOBALS['writes']=[];$GLOBALS['issued']=0;$GLOBALS['csrf']=0;$GLOBALS['foot']=false;
$source=file_get_contents(__DIR__.'/../../../inc/Pet/index.php');
$source=preg_replace('/require_once[^;]+;/', '', $source);
$source=str_replace("include_once 'inc/foot.php';",'$GLOBALS[\'foot\']=true;', $source);
$source=str_replace('exit;', 'throw new \\PetRedirectProbe\\Stop();', $source);
http_response_code(200);ob_start();try {eval('namespace PetRedirectProbe; ?>'.$source);} catch (Stop $e) {}ob_end_clean();
echo json_encode([http_response_code(),$_SESSION['msg']??null,$GLOBALS['writes'],$GLOBALS['issued'],$GLOBALS['foot'],$GLOBALS['csrf']],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
