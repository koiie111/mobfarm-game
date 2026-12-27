<?php
namespace CellarInitHarness {
    function db_row(string $sql,array $params=[]): ?array {
        if (str_contains($sql,'FOR UPDATE')) {
            file_put_contents($GLOBALS['barrier'].'/'.getmypid(),'ready');
            $deadline=microtime(true)+10;
            while (count(glob($GLOBALS['barrier'].'/*'))<2 && microtime(true)<$deadline) usleep(1000);
            if (count(glob($GLOBALS['barrier'].'/*'))<2) throw new \RuntimeException('Нет второго участника');
        }
        return \db_row($sql,$params);
    }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    [$script,$suffix,$GLOBALS['barrier']]=$argv;
    if (!preg_match('/^[a-f0-9]{12}$/D',$suffix)) throw new \RuntimeException('Неверный суффикс');
    $source=file_get_contents(__DIR__.'/../../../inc/lib/cellar_initialization.php');
    $source=str_replace(['declare(strict_types=1);','`kolhoz_user`','`kolhoz_polka2`'],['','`cellar_user_'.$suffix.'`','`cellar_shelf_'.$suffix.'`'],$source);
    eval('declare(strict_types=1); namespace CellarInitHarness; ?>'.$source);
    if (!cellar_initialize(3)) throw new \RuntimeException('Нет игрока');
}
