<?php
namespace MineCleanHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function action_token_consume_tx($uid, $scope, $token): bool { return true; }
    function passgen(): string { return ''; }
    function csrf_q(): string { return ''; }
    function db_exec($sql, array $params = []) {
        if (!empty($GLOBALS['fail_clean']) && str_starts_with($sql, 'UPDATE `kolhoz_user` SET `count_cp2`')) return -1;
        return \db_exec($sql, $params);
    }
    require dirname(__DIR__) . '/test_db_guard.php';
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `level` INT, `rubies` VARCHAR(100), `time_cp2` BIGINT, `count_cp2` INT, `last_recipes` INT, `last_soil2` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_mine` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant2` INT, `cultivator2` TINYINT, `time` INT UNSIGNED) ENGINE=InnoDB');
    $time=2000000000; $mode=$argv[1] ?? '';
    \db_exec('INSERT INTO `kolhoz_user` VALUES (3, 99, ?, ?, 2, 4, 5)', ['100', $mode === 'free' ? $time-1 : $time+100]);
    \db_query('INSERT INTO `kolhoz_mine` VALUES (1,3,7,1,1),(2,4,7,1,1)');
    $GLOBALS['ku']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3'); $ku =& $GLOBALS['ku'];
    if ($mode === 'balance') \db_query("UPDATE `kolhoz_user` SET `rubies`='1' WHERE `id`=3");
    $GLOBALS['fail_clean']=$mode === 'fail';
    $_GET=['mymine'=>1,'clean_mine'=>1,'ok'=>1]; $_SESSION=[];
    $source=file_get_contents(__DIR__.'/../../../inc/mine/clean_mine.php');
    $source=str_replace("include_once 'inc/foot.php';", '', $source);
    ob_start();
    register_shutdown_function(function () {
        ob_end_clean();
        $row=\db_row('SELECT `rubies`, `count_cp2`, `last_recipes` FROM `kolhoz_user` WHERE `id`=3');
        $row['mine']=\db_row('SELECT `id_plant2`, `cultivator2` FROM `kolhoz_mine` WHERE `id`=1');
        $row['other']=\db_row('SELECT `id_plant2`, `cultivator2` FROM `kolhoz_mine` WHERE `id`=2');
        echo json_encode($row);
    });
    try { eval('namespace MineCleanHarness; ?>'.$source); } catch (\RuntimeException $e) {}
}
