<?php
namespace TxFinishHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function mysqli_query($db,$query) { return false; }
    function mysqli_begin_transaction($db) { return true; }
    function mysqli_commit($db) { if (in_array($GLOBALS['finish_mode'],['commit_throw','commit_and_rollback'],true)) throw new \RuntimeException('commit failure'); return $GLOBALS['finish_mode']!=='commit_false'; }
    function mysqli_rollback($db) { if (in_array($GLOBALS['finish_mode'],['rollback_throw','original_and_rollback','commit_and_rollback','sql_and_rollback'],true)) throw new \RuntimeException('rollback failure'); return $GLOBALS['finish_mode']!=='rollback_false'; }
    $source=file_get_contents(__DIR__.'/../../../inc/db.php'); eval('namespace TxFinishHarness; use \\Throwable; use \\RuntimeException; ?>'.$source);
    $GLOBALS['finish_mode']=$argv[1]; $db=new \stdClass(); $events=[]; $error=null;
    try {
        db_tx(function () use (&$events) {
            db_tx_on_rollback(function () use (&$events) { $events[]='restored'; });
            db_tx_on_commit(function () use (&$events) { $events[]='committed'; });
            if ($GLOBALS['finish_mode']==='sql_and_rollback') db_run('SELECT SECRET');
            if ($GLOBALS['finish_mode']==='original_and_rollback') throw new \LogicException('original failure');
            return !in_array($GLOBALS['finish_mode'],['rollback_throw','rollback_false'],true);
        });
    } catch (\Throwable $e) { $error=get_class($e).':'.$e->getMessage(); }
    $after=db_tx_state(); $GLOBALS['finish_mode']='success'; $second=db_tx(fn()=>42);
    echo json_encode(['error'=>$error,'events'=>$events,'depth'=>$after['depth'],'commit'=>count($after['commit']),'rollback'=>count($after['rollback']),'second'=>$second]);
}
