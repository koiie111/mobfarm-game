<?php
namespace BroadcastHarness {
    require __DIR__.'/../../../inc/config.php';
    $config=\app_config_defaults();
    $mode=$argv[1] ?? '';
    if (str_starts_with($mode,'limit_')) $config['BROADCAST_MESSAGE_MAX_CHARS']=5;
    \app_config_current($config);
    function strlen2($str): int { return mb_strlen($str); }
    function db_querll($sql) {
        if (str_starts_with($sql,'SELECT `id`')) return (object)['users'=>[['id'=>4]]];
        if (str_starts_with($sql,'INSERT INTO')) { $GLOBALS['sends']++; return true; }
        return (object)['count'=>1];
    }
    function db_fetch_array($q) { return array_shift($q->users); }
    function db_result($q,$row) { return $q->count; }
    function db_escape($s) { return $s; }
    function msg($s): void {}
    function csrf_field(): string { return ''; }
    $GLOBALS['sends']=0; $user=['id'=>3,'set_translit'=>0]; $time=time();
    $_POST=['save'=>1,'msg'=>str_repeat('x',match($mode) {'limit_ok'=>5,'limit_long'=>6,'default_ok'=>1024,'default_long'=>1025})];
    $source=file_get_contents(__DIR__.'/../../../inc/send.php');
    ob_start(); eval('namespace BroadcastHarness; ?>'.$source); ob_end_clean();
    echo json_encode(['sends'=>$GLOBALS['sends'],'error'=>$err ?? null],JSON_THROW_ON_ERROR);
}
