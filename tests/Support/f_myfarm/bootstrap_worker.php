<?php
namespace PondBootstrapHarness {
    function db_querll($sql,array $params=[]) {
        $result=\db_query($sql,$params);
        if (str_starts_with($sql, 'SELECT COUNT(`id`) FROM `pond_ground_')) {
            file_put_contents($GLOBALS['barrier'].'/'.getmypid(), 'ready');
            $deadline=microtime(true)+5;
            while (count(glob($GLOBALS['barrier'].'/*'))<2 && microtime(true)<$deadline) usleep(1000);
        }
        return $result;
    }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php';
    require __DIR__.'/../../../inc/lib/catalog.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    [$script,$suffix,$GLOBALS['barrier']]=$argv;
    if (!preg_match('/^[a-f0-9]{12}$/D',$suffix)) throw new \RuntimeException('Неверный тестовый суффикс');
    $ku=['id'=>3,'level'=>30];
    $source=file_get_contents(__DIR__.'/../../../inc/f_myfarm.php');
    $source=substr($source,0,strpos($source,"if(\$ku['level']<2)"));
    $helper=file_get_contents(__DIR__.'/../../../inc/lib/pond_initialization.php');
    $helper=str_replace(['declare(strict_types=1);','`kolhoz_user`','`kolhoz_ground_f`'],['','`pond_user_'.$suffix.'`','`pond_ground_'.$suffix.'`'],$helper);
    eval('declare(strict_types=1); namespace PondBootstrapHarness; ?>'.$helper);
    $source=str_replace(["require_once __DIR__ . '/lib/catalog_image.php';", "require_once __DIR__ . '/lib/catalog.php';", "require_once __DIR__ . '/lib/action_token.php';", "require_once __DIR__ . '/lib/pond_initialization.php';"], '', $source);
    $source=str_replace(['`kolhoz_user`','`kolhoz_ground_f`'],['`pond_user_'.$suffix.'`','`pond_ground_'.$suffix.'`'],$source);
    eval('namespace PondBootstrapHarness; ?>'.$source);
}
