<?php
namespace MineNewHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function passgen(): string { return ''; }
    function csrf_q(): string { return ''; }
    function db_exec($sql, array $params = []) {
        if (!empty($GLOBALS['fail_mine_insert']) && str_starts_with($sql, 'INSERT INTO `kolhoz_mine`')) return -1;
        return \db_exec($sql, $params);
    }
    require dirname(__DIR__) . '/test_db_guard.php';
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/functions.php';
    require __DIR__ . '/../../../inc/lib/action_token.php';
    session_start();
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `level` INT, `rubies` VARCHAR(100)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_action_claim` (`token_hash` BINARY(32) PRIMARY KEY, `user_id` INT NOT NULL, `scope` VARCHAR(128) NOT NULL, `expires` INT NOT NULL) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_mine` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3, 99, '100')");
    $mode=$argv[1] ?? '';
    $count=$mode === 'initial' ? 0 : ($mode === 'free' ? 49 : ($mode === 'limit' ? 50 : 4));
    for($i=0;$i<$count;$i++) \db_query('INSERT INTO `kolhoz_mine` SET `id_user` = 3');
    $GLOBALS['fail_mine_insert']=$mode === 'fail';
    $GLOBALS['ku']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3'); $ku =& $GLOBALS['ku'];
    if ($mode === 'balance') \db_query("UPDATE `kolhoz_user` SET `rubies` = '1' WHERE `id` = 3");
    $_SESSION=[]; $_GET=['mymine'=>1, 'new_mine'=>1, 'ok'=>1, 'once'=>\action_token_issue(3, 'mine_purchase')];
    $source=file_get_contents(__DIR__.'/../../../inc/mine/new_mine.php');
    $source=str_replace(["include_once 'inc/foot.php';", "require_once __DIR__ . '/../lib/action_token.php';"], ['', ''], $source);
    ob_start();
    register_shutdown_function(function () {
        ob_end_clean();
        $row=\db_row('SELECT `rubies` FROM `kolhoz_user` WHERE `id` = 3');
        $row['mines']=(int)\db_val('SELECT COUNT(*) FROM `kolhoz_mine`');
        echo json_encode($row);
    });
    try { eval('namespace MineNewHarness; ?>' . $source); } catch (\RuntimeException $e) {}
}
