<?php
namespace TreeIncomeConcurrentHarness {
    function action_token_consume_tx($uid,$scope,$token): bool { return true; }
    function csrf_check() {} function passgen() { return 'test'; }
    function wallet_adjust($uid,$currency,$amount) {
        $table='income_user_'.$GLOBALS['suffix'];
        if (\db_exec("UPDATE `$table` SET `money` = `money` + ? WHERE `id` = ?",[$amount,$uid])<0) throw new \RuntimeException('Ошибка баланса');
    }
    function ct_wallet_add($id,$currency,$amount) {
        $table='income_ct_'.$GLOBALS['suffix'];
        if (\db_exec("UPDATE `$table` SET `money` = `money` + ? WHERE `id` = ?",[$amount,$id])<0) throw new \RuntimeException('Ошибка налога');
    }
    function db_querll($sql,array $params=[]) {
        $result=\db_query($sql,$params);
        if (str_starts_with($sql, 'SELECT * FROM `income_ground_') || str_starts_with($sql, 'SELECT * FROM `income_pet_')) {
            file_put_contents($GLOBALS['barrier'].'/'.getmypid(), 'ready');
            $deadline=microtime(true)+5;
            while(count(glob($GLOBALS['barrier'].'/*'))<2 && microtime(true)<$deadline) usleep(1000);
        }
        return $result;
    }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    [$script,$suffix,$GLOBALS['barrier'],$mode]=$argv;
    if (!preg_match('/^[a-f0-9]{12}$/D',$suffix)) throw new \RuntimeException('Неверный тестовый суффикс');
    $GLOBALS['suffix']=$suffix; $time=1700000000;
    $ku=\db_row('SELECT * FROM `income_user_'.$suffix.'` WHERE `id`=3'); $GLOBALS['ku'] =& $ku;
    $mc=\db_row('SELECT * FROM `income_ct_'.$suffix.'` WHERE `id`=7'); $GLOBALS['mc'] =& $mc;
    $action=$mode === 'single' ? 't_money' : 't_money_all';
    $parameter=$mode === 'single' ? 'money' : 'money_all';
    $_GET=['mytreefarm'=>1,$parameter=>1]; $_SESSION=[];
    $replace=['`kolhoz_user`'=>'`income_user_'.$suffix.'`','`kolhoz_treeground`'=>'`income_ground_'.$suffix.'`','`kolhoz_tree`'=>'`income_pet_'.$suffix.'`','`kolhoz_collective_cash`'=>'`income_cash_'.$suffix.'`'];
    $helper=file_get_contents(__DIR__.'/../../../inc/lib/tree_income.php');
    $helper=str_replace(array_keys($replace),array_values($replace),$helper);
    eval('declare(strict_types=1); namespace TreeIncomeConcurrentHarness; ?>'.str_replace('declare(strict_types=1);', '', $helper));
    $source=file_get_contents(__DIR__.'/../../../inc/'.$action.'.php');
    $source=str_replace("require_once 'inc/lib/tree_income.php';",'', $source);
    $source=str_replace(array_keys($replace),array_values($replace),$source);
    ob_start(); eval('namespace TreeIncomeConcurrentHarness; ?>'.$source);
}
