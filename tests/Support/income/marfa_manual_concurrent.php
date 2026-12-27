<?php
namespace MarfaManualConcurrency {
    function collective_rating_credit_context($n,$uid,&$collective,&$member,$time) {}
    function wallet_adjust($uid,$currency,$amount) { $table='marfa_user_'.$GLOBALS['suffix']; if (\db_exec("UPDATE `$table` SET `money` = `money` + ? WHERE `id` = ?",[$amount,$uid])<0) throw new \RuntimeException('Ошибка баланса'); }
    function ct_wallet_add($id,$currency,$amount) { $table='marfa_ct_'.$GLOBALS['suffix']; if (\db_exec("UPDATE `$table` SET `money` = `money` + ? WHERE `id` = ?",[$amount,$id])<0) throw new \RuntimeException('Ошибка налога'); }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    [$script,$suffix,$dir,$mode]=$argv;
    if (!preg_match('/^[a-f0-9]{12}$/D',$suffix)) throw new \RuntimeException('Неверный суффикс');
    $GLOBALS['suffix']=$suffix; $time=1700000000;
    $user='marfa_user_'.$suffix; $ct='marfa_ct_'.$suffix;
    $ku=\db_row("SELECT * FROM `$user` WHERE `id`=3"); $GLOBALS['ku'] =& $ku;
    $mcu=null; $mc=\db_row("SELECT * FROM `$ct` WHERE `id`=7"); $GLOBALS['mc'] =& $mc;
    $replace=['`kolhoz_user`'=>"`$user`",'`kolhoz_petground`'=>'`marfa_ground_'.$suffix.'`','`kolhoz_pet`'=>'`marfa_pet_'.$suffix.'`','`kolhoz_collective_cash`'=>'`marfa_cash_'.$suffix.'`'];
    $helper=file_get_contents(__DIR__.'/../../../inc/lib/pet_income.php');
    eval('declare(strict_types=1); namespace MarfaManualConcurrency; ?>'.str_replace(['declare(strict_types=1);',...array_keys($replace)],['',...array_values($replace)],$helper));
    if ($mode==='manual') {
        \db_tx(function () use ($user,$dir,$time,$mc) {
            \db_row("SELECT `id` FROM `$user` WHERE `id`=3 FOR UPDATE");
            file_put_contents($dir.'/locked','1');
            $deadline=microtime(true)+5; while (!file_exists($dir.'/started') && microtime(true)<$deadline) usleep(1000);
            usleep(400000);
            try { collect_pet_income(3,null,$time,1,$mc); } catch (\Throwable $e) { fwrite(STDERR, 'MySQL errno '.mysqli_errno($GLOBALS['db']).PHP_EOL); throw $e; }
        });
    } else {
        if ($mode==='stale') \db_exec("UPDATE `$user` SET `workman`=0 WHERE `id`=3");
        $deadline=microtime(true)+5; while (!file_exists($dir.'/locked') && microtime(true)<$deadline) usleep(1000);
        file_put_contents($dir.'/started','1');
        require_once __DIR__.'/../../../inc/lib/manual_pet_food.php';
        $source=file_get_contents(__DIR__.'/../../../inc/tick/marfa.php');
        $source=str_replace("require_once __DIR__ . '/../lib/manual_pet_food.php';",'', $source);
        $source=str_replace(array_keys($replace),array_values($replace),$source);
        eval('declare(strict_types=1); namespace MarfaManualConcurrency; ?>'.str_replace('declare(strict_types=1);','',$source));
    tick_marfa($ku,$time,[],$mc,$mcu,$GLOBALS['db']);
    }
}
