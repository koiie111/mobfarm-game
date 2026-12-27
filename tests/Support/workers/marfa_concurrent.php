<?php
namespace MarfaConcurrentHarness {
    function collective_rating_credit_context($n,$uid,&$collective,&$member,$time) {}
    function wallet_adjust($id,$cur,$delta) {
        $table='marfa_user_'.$GLOBALS['suffix'];
        $n=\db_exec("UPDATE `$table` SET `rating` = `rating` + ? WHERE `id` = ?",[$delta,$id]);
        if ($n<0) throw new \RuntimeException('Ошибка опыта');
        return \db_val("SELECT `rating` FROM `$table` WHERE `id` = ?",[$id]);
    }
    function db_query($sql,array $params=[]) {
        $result=\db_query($sql,$params);
        if (str_starts_with($sql, 'SELECT * FROM `marfa_warehouse_')) {
            file_put_contents($GLOBALS['barrier'].'/'.getmypid(), 'ready');
            $deadline=microtime(true)+5;
            while(count(glob($GLOBALS['barrier'].'/*'))<2 && microtime(true)<$deadline) usleep(1000);
        }
        return $result;
    }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    [$script,$suffix,$GLOBALS['barrier']]=$argv;
    if (!preg_match('/^[a-f0-9]{12}$/D',$suffix)) throw new \RuntimeException('Неверный тестовый суффикс');
    $GLOBALS['suffix']=$suffix;
    $ku=\db_row('SELECT * FROM `marfa_user_'.$suffix.'` WHERE `id`=3'); $GLOBALS['ku'] =& $ku;
    $time=1700000000; $_SESSION=[]; $mc=null; $mcu=null;
    require_once __DIR__.'/../../../inc/lib/manual_pet_food.php';
        $source=file_get_contents(__DIR__.'/../../../inc/tick/marfa.php');
        $source=str_replace("require_once __DIR__ . '/../lib/manual_pet_food.php';",'', $source);
    $source=str_replace(['`kolhoz_user`','`kolhoz_petground`','`kolhoz_pet`','`kolhoz_warehouse`'],['`marfa_user_'.$suffix.'`','`marfa_ground_'.$suffix.'`','`marfa_pet_'.$suffix.'`','`marfa_warehouse_'.$suffix.'`'],$source);
    eval('declare(strict_types=1); namespace MarfaConcurrentHarness; ?>'.str_replace('declare(strict_types=1);','',$source));
    tick_marfa($ku,$time,[],$mc,$mcu,$GLOBALS['db']);
}
