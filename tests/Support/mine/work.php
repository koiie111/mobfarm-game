<?php
namespace MineWorkHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    // Синтетический процент проверяет формулу отдельно от пустого бонуса действующей техники.
    function tech_bonuses(array $player, $collective, int $time): array {
        return ['skidko_act_skid' => $player['mine'] * 20];
    }
    function action_token_consume_tx($uid, $scope, $token): bool { return true; }
    function passgen(): string { return ''; }
    function csrf_q(): string { return ''; }
    function update_mc($rating): void {}
    function db_exec($sql, array $params = []) {
        if (!empty($GLOBALS['fail_work']) && str_starts_with($sql, 'UPDATE `kolhoz_mine` SET `id_plant2`')) return -1;
        return \db_exec($sql, $params);
    }
    require dirname(__DIR__) . '/test_db_guard.php';
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `level` INT, `money` VARCHAR(100), `rating` VARCHAR(100), `mine` INT, `last_mine` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_mine` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant2` INT, `bomb` TINYINT, `time_soil2` INT UNSIGNED, `time_water2` INT UNSIGNED, `soil2` TINYINT, `time` INT UNSIGNED) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_quarry` (`id` INT PRIMARY KEY, `level` INT, `cena` INT, `rating` INT, `time_soil2` INT UNSIGNED, `time` INT UNSIGNED) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3, 35, '500', '100', 1, 1)");
    \db_query('INSERT INTO `kolhoz_mine` VALUES (1,3,0,1,0,0,0,0),(2,3,0,1,0,0,0,0),(3,3,0,0,0,0,0,0),(4,4,0,1,0,0,0,0)');
    \db_query('INSERT INTO `kolhoz_quarry` VALUES (1, 1, 100, 10, 600, 6000)');
    $GLOBALS['ku']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $ku =& $GLOBALS['ku'];
    $mode=$argv[2] ?? ''; $action=$argv[1];
    if ($mode === 'revoked') \db_query('UPDATE kolhoz_user SET mine=0 WHERE id=3');
    if ($mode === 'partial') \db_query("UPDATE kolhoz_user SET money='159' WHERE id=3");
    if ($mode === 'level') \db_query('UPDATE kolhoz_user SET level=8 WHERE id=3');
    if ($mode === 'resource') \db_query('UPDATE kolhoz_quarry SET level=36 WHERE id=1');
    if ($mode === 'balance') \db_query("UPDATE `kolhoz_user` SET `money`='1' WHERE `id`=3");
    if ($mode === 'rating') \db_query("UPDATE `kolhoz_user` SET `rating`='200' WHERE `id`=3");
    $GLOBALS['fail_work']=$mode === 'fail';
    $mine_act_skid=20; $gos=['id_plant2'=>0,'type'=>''];
    if (str_starts_with($mode, 'order_')) {
        $mc=['id'=>7];
        $gos=match ($mode) {
            'order_absent' => [],
            'order_mismatch' => ['id_plant2'=>2, 'type'=>'rating'],
            'order_match' => ['id_plant2'=>1, 'type'=>'rating'],
            'order_no_type' => ['id_plant2'=>1],
        };
        set_error_handler(static function ($severity, $message, $file, $line) { throw new \ErrorException($message, 0, $severity, $file, $line); });
    }
    $_GET=['mymine'=>1];
    if ($action === 'single') { $_GET['hat_work']=1; $_GET['select']=1; }
    else $_GET['hat_work_all']=1;
    $_SESSION=[]; $time=2000000000;
    $source=file_get_contents(__DIR__.'/../../../inc/mine/hat_work'.($action === 'single' ? '' : '_all').'.php');
    $source=str_replace("include_once 'inc/foot.php';", '', $source);
    ob_start();
    register_shutdown_function(function () {
        ob_end_clean();
        $row=\db_row('SELECT `money`, `rating`, `last_mine` FROM `kolhoz_user` WHERE `id`=3');
        $row['started']=(int)\db_val('SELECT COUNT(*) FROM `kolhoz_mine` WHERE `id_user`=3 AND `id_plant2`=1');
        $row['other']=(int)\db_val('SELECT `id_plant2` FROM `kolhoz_mine` WHERE `id`=4');
        echo json_encode($row);
    });
    try { eval('namespace MineWorkHarness; ?>'.$source); } catch (\RuntimeException $e) {}
}
