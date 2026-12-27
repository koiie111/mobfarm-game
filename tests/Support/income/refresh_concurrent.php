<?php
namespace RefreshRaceHarness {
    function wallet_adjust($uid,$currency,$amount) { $u='refresh_user_'.$GLOBALS['suffix']; if (\db_exec("UPDATE `$u` SET `money`=`money`+? WHERE `id`=?",[$amount,$uid])<0) throw new \RuntimeException('Ошибка начисления'); }
    function db_exec($sql,array $params=[]) {
        if (!empty($GLOBALS['refresh_mode']) && str_starts_with($sql,'UPDATE `refresh_ground_')) {
            file_put_contents($GLOBALS['barrier'].'/ready','1');
            $deadline=microtime(true)+5; while (!file_exists($GLOBALS['barrier'].'/release') && microtime(true)<$deadline) usleep(1000);
        }
        return \db_exec($sql,$params);
    }
    function db_querll($sql,array $params=[]) {
        $isSelect=str_starts_with($sql,'SELECT * FROM `refresh_ground_');
        if (!$isSelect && str_starts_with($sql,'UPDATE `refresh_ground_') && !empty($GLOBALS['refresh_mode'])) {
            file_put_contents($GLOBALS['barrier'].'/ready','1');
            $deadline=microtime(true)+5; while (!file_exists($GLOBALS['barrier'].'/release') && microtime(true)<$deadline) usleep(1000);
        }
        $result=\db_query($sql,$params);
        if ($isSelect && !empty($GLOBALS['refresh_mode'])) {
            file_put_contents($GLOBALS['barrier'].'/ready','1');
            $deadline=microtime(true)+5; while (!file_exists($GLOBALS['barrier'].'/release') && microtime(true)<$deadline) usleep(1000);
        }
        return $result;
    }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    [$script,$suffix,$GLOBALS['barrier'],$kind,$mode]=$argv;
    if (!preg_match('/^[a-f0-9]{12}$/D',$suffix)) throw new \RuntimeException('Неверный суффикс');
    $GLOBALS['suffix']=$suffix; $time=1700000000; $GLOBALS['refresh_mode']=$mode==='refresh';
    $u='refresh_user_'.$suffix; $g='refresh_ground_'.$suffix; $p='refresh_pet_'.$suffix;
    $ku=\db_row("SELECT * FROM `$u` WHERE `id`=3"); $GLOBALS['ku'] =& $ku;
    $replace=['`kolhoz_user`'=>"`$u`",'`kolhoz_petground`'=>"`$g`",'`kolhoz_treeground`'=>"`$g`",'`kolhoz_pet`'=>"`$p`",'`kolhoz_tree`'=>"`$p`"];
    if ($mode==='refresh' || $mode==='monotonic' || $mode==='boundary') {
        $source=file_get_contents(__DIR__.'/../../../inc/tick/animal_income.php');
        $source=str_replace(['declare(strict_types=1);',...array_keys($replace)],['',...array_values($replace)],$source);
        eval('declare(strict_types=1); namespace RefreshRaceHarness; ?>'.$source);
        $tick=$kind==='pet' ? __NAMESPACE__.'\\tick_pet_income' : __NAMESPACE__.'\\tick_tree_income';
        if ($mode==='monotonic' || $mode==='boundary') { foreach ($mode==='monotonic' ? [101,100,101] : [100,101] as $t) $tick(3,$t); }
        else $tick(3,$time);
    } else {
        $helper=file_get_contents(__DIR__.'/../../../inc/lib/'.($kind==='pet'?'pet_income':'tree_income').'.php');
        eval('declare(strict_types=1); namespace RefreshRaceHarness; ?>'.str_replace(['declare(strict_types=1);',...array_keys($replace)],['',...array_values($replace)],$helper));
        if ($kind==='pet') collect_pet_income(3,null,$time,1,null); else collect_tree_income(3,null,$time,1,null);
    }
}
