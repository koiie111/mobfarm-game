<?php
namespace BulkWorker {
    require dirname(__DIR__).'/test_db_guard.php';
    require __DIR__.'/../../../inc/db.php';
    require __DIR__.'/../../../inc/lib/wallet.php';
    require __DIR__.'/../../../inc/lib/animal_bulk_purchase.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    [$script,$kind,$mode,$dir,$tag]=$argv;
    if (!in_array($kind,['pet','tree'],true) || !in_array($mode,['all','single','slot'],true)) throw new \RuntimeException('Неверный режим');
    function csrf_check() {} function passgen() { return 'test'; }
    function action_token_consume_tx($uid,$scope,$token): bool { return true; }
    $ku=\db_row('SELECT * FROM kolhoz_user WHERE id=3'); $GLOBALS['ku'] =& $ku; $time=123456;
    $_GET=[$kind==='pet'?'mypetfarm':'mytreefarm'=>1,'buy'=>1,'select'=>1,'ok'=>1];
    if ($mode==='slot') {
        require __DIR__.'/../../../inc/lib/'.($kind==='pet'?'petground':'treeground').'_purchase.php';
        // Реальная формула cpg нужна только покупке места; данные синтетические.
        require __DIR__.'/../../../inc/functions.php';
        session_start();
        $token=\action_token_issue(3,$kind==='pet'?'pet_new_ground':'tree_new_ground');
    }
    file_put_contents($dir.'/'.$tag,'1');
    $deadline=microtime(true)+10;
    while (!file_exists($dir.'/go')) { if (microtime(true)>$deadline) throw new \RuntimeException('Таймаут барьера'); usleep(1000); }
    if ($mode==='all') { \animal_bulk_purchase(3,$kind,1,$time); exit; }
    if ($mode==='slot') { $fn=$kind==='pet'?'petground_purchase':'treeground_purchase'; $fn(3,$token); exit; }
    eval('namespace BulkWorker; ?>'.file_get_contents(__DIR__.'/../../../inc/'.($kind==='pet'?'buy_animal.php':'buy_tree.php')));
}
