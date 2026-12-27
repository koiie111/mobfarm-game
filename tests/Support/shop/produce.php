<?php
namespace ProduceShopHarness {
    function csrf_check(): void {}
    function csrf_q(): string { return ''; }
    function k_page($n,$s): int { return 1; }
    function page($n): int { return 1; }
    function hsc($s): string { return (string)$s; }
    function msg_game($s): void {}
    function no_money($s): void {}
    function no_rubies($s): void {}
    function db_querll($sql, array $params=[]) { return \db_query($sql, $params); }
    function minus_money($v) { return \wallet_adjust(3, 'money', $v, -1); }
    function minus_rubies($v) { return \wallet_adjust(3, 'rubies', $v, -1); }
    require dirname(__DIR__) . '/test_db_guard.php';
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    require __DIR__ . '/../../../inc/lib/action_token.php';
    session_start();
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `level` INT, `money` VARCHAR(100), `rubies` VARCHAR(100)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_plant` (`id` INT PRIMARY KEY, `level` INT, `money` INT, `count` INT, `name` VARCHAR(30)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_plant2` (`id` INT PRIMARY KEY, `level` INT, `cena` INT, `name` VARCHAR(30)) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `kolhoz_warehouse` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `id_plant` INT, `count` INT, `arena` ENUM('0','1'), `shop` TINYINT NULL) ENGINE=InnoDB");
    \db_query("CREATE TEMPORARY TABLE `kolhoz_market` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `id_plant2` INT, `count` INT, `arena` ENUM('0','1')) ENGINE=InnoDB");
    \db_query("INSERT INTO `kolhoz_user` VALUES (3, 35, '1000', '1000')");
    \db_query("INSERT INTO `kolhoz_plant` VALUES (5, 1, 2, 1, 'test')");
    \db_query("INSERT INTO `kolhoz_plant2` VALUES (5, 1, 2, 'test')");
    $GLOBALS['ku']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $ku =& $GLOBALS['ku'];
    $kind=$argv[1]; $mode=$argv[2] ?? '';
    if ($kind === 'plant' && in_array($mode, ['own', 'unknown'], true)) \db_exec("INSERT INTO `kolhoz_warehouse` (`id_user`,`id_plant`,`count`,`arena`,`shop`) VALUES (3,5,5,'0',?)", [$mode === 'own' ? 0 : null]);
    if ($mode === 'balance') \db_query("UPDATE `kolhoz_user` SET `money`='1', `rubies`='1' WHERE `id`=3");
    if ($mode === 'free') {
        \db_query('UPDATE `kolhoz_plant` SET `money`=0 WHERE `id`=5');
        \db_query('UPDATE `kolhoz_plant2` SET `cena`=0 WHERE `id`=5');
    }
    \db_query('CREATE TEMPORARY TABLE `kolhoz_action_claim` (`token_hash` BINARY(32) PRIMARY KEY, `user_id` INT UNSIGNED, `scope` VARCHAR(128), `expires` INT UNSIGNED) ENGINE=InnoDB');
    $scope=$kind === 'plant' ? 'buy_plant' : 'buy_recipe';
    $_GET=['select'=>5,'once'=>\action_token_issue(3,$scope)]; $set=['p_str'=>10];
    $table=$kind === 'plant' ? 'kolhoz_warehouse' : 'kolhoz_market';
    if ($mode === 'overflow') {
        $column=$kind === 'plant' ? 'id_plant' : 'id_plant2';
        \db_exec("INSERT INTO `$table` (`id_user`,`$column`,`count`,`arena`) VALUES (3,5,2147483640,'0')");
    }
    if ($mode === 'fail') \db_query("ALTER TABLE `$table` ADD CONSTRAINT `shop_test_limit` CHECK (`count` < 100)");
    $source=file_get_contents(__DIR__.'/../../../inc/'.($kind === 'plant' ? 'buy_plant.php' : 'buy_plant2.php'));
    $source=str_replace("include_once 'inc/foot.php';", '', $source);
    ob_start();
    register_shutdown_function(function () use ($table) {
        ob_end_clean();
        $row=\db_row('SELECT `money`, `rubies` FROM `kolhoz_user` WHERE `id`=3');
        if ($table === 'kolhoz_warehouse') $row['shop']=\db_val("SELECT `shop` FROM `$table` WHERE `id_user`=3 LIMIT 1");
        $row['ordinary']=(int)\db_val("SELECT COUNT(*) FROM `$table` WHERE `arena` = '0'");
        $row['rows']=(int)\db_val("SELECT COUNT(*) FROM `$table`");
        $row['goods']=(int)\db_val("SELECT COALESCE(SUM(`count`),0) FROM `$table` WHERE `id_user`=3");
        echo json_encode($row);
    });
    try {
        eval('namespace ProduceShopHarness; ?>'.$source);
        if ($mode === 'twice') { $_GET['once']=\action_token_issue(3,$scope); eval('namespace ProduceShopHarness; ?>'.$source); }
    } catch (\RuntimeException $e) {}
}
