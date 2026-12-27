<?php
namespace MineBombHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function action_token_consume_tx($uid, $scope, $token): bool { return true; }
    function passgen(): string { return ''; }
    function update_mc($rating): void {}
    function db_query($sql, array $params = []) {
        $result=\db_query($sql, $params);
        if (!empty($GLOBALS['bomb_race']) && str_starts_with($sql, 'SELECT COUNT(*) FROM `kolhoz_mine`')) {
            $GLOBALS['bomb_race']=false;
            \db_exec('UPDATE `kolhoz_mine` SET `bomb` = 1 WHERE `id` = 1');
        }
        return $result;
    }
    function db_exec($sql, array $params = []) {
        if (!empty($GLOBALS['fail_energy']) && str_starts_with($sql, 'UPDATE `kolhoz_user` SET `energi`')) return -1;
        return \db_exec($sql, $params);
    }
    require dirname(__DIR__) . '/test_db_guard.php';
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `level` INT, `bomber` INT, `rating` VARCHAR(100), `energi` DECIMAL(10,2)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_mine` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant2` INT, `bomb` TINYINT, `time` INT UNSIGNED) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3, 99, 1, '100', 100)");
    \db_query('INSERT INTO `kolhoz_mine` VALUES (1,3,0,0,0),(2,3,0,0,0),(3,4,0,0,0)');
    $GLOBALS['ku']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $ku =& $GLOBALS['ku'];
    $action=$argv[1]; $mode=$argv[2] ?? '';
    if ($mode === 'rating') \db_query("UPDATE `kolhoz_user` SET `rating`='200' WHERE `id`=3");
    $GLOBALS['bomb_race']=$mode === 'race'; $GLOBALS['fail_energy']=$mode === 'fail';
    if ($mode==='race') { \db_exec('UPDATE `kolhoz_mine` SET `bomb`=1 WHERE `id`=1'); $GLOBALS['bomb_race']=false; }
    $bomber_act=0; $rat_school_act=0; $_GET=['mymine'=>1];
    if ($action === 'single') $_GET['bomb']=1; else $_GET['bomb_all']=1;
    $_SESSION=[]; $time=2000000000;
    $source=file_get_contents(__DIR__.'/../../../inc/mine/bomb'.($action === 'single' ? '' : '_all').'.php');
    ob_start();
    register_shutdown_function(function () {
        ob_end_clean();
        $row=\db_row('SELECT `rating`, `energi` FROM `kolhoz_user` WHERE `id`=3');
        $row['bombed']=(int)\db_val('SELECT COUNT(*) FROM `kolhoz_mine` WHERE `id_user`=3 AND `bomb`=1');
        $row['other']=(int)\db_val('SELECT `bomb` FROM `kolhoz_mine` WHERE `id`=3');
        echo json_encode($row);
    });
    try { eval('namespace MineBombHarness; ?>'.$source); } catch (\RuntimeException $e) {}
}
