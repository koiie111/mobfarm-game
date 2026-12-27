<?php
namespace SellRaceHarness {
    function csrf_check() {} function passgen() { return 'test'; }
    function action_token_consume_tx($uid,$scope,$token): bool { return true; }
    function wallet_add($uid,$currency,$amount) { $u='sell_user_'.$GLOBALS['suffix']; if (\db_exec("UPDATE `$u` SET `money`=`money`+? WHERE `id`=?",[$amount,$uid])<0) throw new \RuntimeException('Ошибка начисления'); }
    function barrier() { file_put_contents($GLOBALS['barrier'].'/ready','1'); $deadline=microtime(true)+5; while (!file_exists($GLOBALS['barrier'].'/release') && microtime(true)<$deadline) usleep(1000); }
    function db_val($sql,array $params=[]) { $r=\db_val($sql,$params); if ($GLOBALS['bulk'] && str_starts_with($sql,'SELECT SUM(')) barrier(); return $r; }
    function db_all($sql,array $params=[]) { $r=\db_all($sql,$params); if ($GLOBALS['bulk'] && str_contains($sql,'FOR UPDATE') && str_contains($sql,'JOIN')) barrier(); return $r; }
    function db_querll($sql,array $params=[]) { return \db_query($sql,$params); }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    [$script,$suffix,$GLOBALS['barrier'],$mode,$kind]=$argv;
    if (!preg_match('/^[a-f0-9]{12}$/D',$suffix)) throw new \RuntimeException('Неверный суффикс');
    $GLOBALS['suffix']=$suffix; $GLOBALS['bulk']=$mode==='all'; $u='sell_user_'.$suffix; $g='sell_ground_'.$suffix; $p='sell_pet_'.$suffix;
    $ku=\db_row("SELECT * FROM `$u` WHERE `id`=3"); $GLOBALS['ku'] =& $ku; $_GET=['ok'=>1,$mode==='all'?($kind==='tree'?'sell_all_t':'sell_all'):'sell'=>1];
    $source=file_get_contents(__DIR__.'/../../../inc/'.($mode==='all'?($kind==='tree'?'sell_tree_all':'sell_animal_all'):($kind==='tree'?'sell_tree':'sell_animal')).'.php');
    $replace=['`kolhoz_user`'=>"`$u`",'`kolhoz_petground`'=>"`$g`",'`kolhoz_pet`'=>"`$p`",'`kolhoz_treeground`'=>"`$g`",'`kolhoz_tree`'=>"`$p`"];
    $helper=file_get_contents(__DIR__.'/../../../inc/lib/animal_sale.php');
    $helper=str_replace(['declare(strict_types=1);',"'kolhoz_petground'","'kolhoz_treeground'","'kolhoz_pet'","'kolhoz_tree'","`kolhoz_user`"],['',"'$g'","'$g'","'$p'","'$p'","`$u`"],$helper);
    eval('namespace SellRaceHarness; ?>'.$helper);
    eval('namespace SellRaceHarness; ?>'.str_replace(array_keys($replace),array_values($replace),$source));
}
