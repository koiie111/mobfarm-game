<?php
namespace HistoryHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function csrf_check() {}
    function no_rubies($n) {}
    function db_query($sql, array $params = []) { if (($GLOBALS['mode'] ?? '') === 'fail' && stripos($sql, 'DELETE FROM `kolhoz_collective_history`') === 0) return false; return \db_query($sql, $params); }
    function db_exec($sql, array $params = []) { if (($GLOBALS['mode'] ?? '') === 'fail' && stripos($sql, 'DELETE FROM `kolhoz_collective_history`') === 0) return -1; return \db_exec($sql, $params); }
    require dirname(__DIR__) . '/test_db_guard.php';
    require __DIR__ . '/../../../inc/db.php'; require __DIR__ . '/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `rubies` VARCHAR(100)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_collective_history` (`id` INT PRIMARY KEY, `id_user` INT) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3, '150')");
    \db_query('INSERT INTO `kolhoz_collective_history` VALUES (1,3),(2,4)');
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $ank=$ku;
    $GLOBALS['mode']=$argv[1] ?? '';
    if ($GLOBALS['mode'] === 'balance') \db_query("UPDATE `kolhoz_user` SET `rubies`='1' WHERE `id`=3");
    $_GET=['clean'=>1,'ok'=>1];
    require_once __DIR__.'/../../../inc/lib/action_token.php';
    \db_query('CREATE TEMPORARY TABLE kolhoz_action_claim LIKE kolhoz_action_claim');
    session_start();
    $_GET['once'] = \action_token_issue(3, 'profile_history_clean');
    $source=file_get_contents(__DIR__ . '/../../../inc/history.php');
    $source=substr($source, 0, strpos($source, 'echo "<div class=\'event\'>'));
    ob_start();
    try { eval('namespace HistoryHarness; ?>'.$source); } catch (\RuntimeException $e) {}
    ob_end_clean();
    echo json_encode([\db_row('SELECT `rubies` FROM `kolhoz_user` WHERE `id`=3')['rubies'], \db_row('SELECT COUNT(*) AS n FROM `kolhoz_collective_history` WHERE `id_user`=3')['n'], \db_row('SELECT COUNT(*) AS n FROM `kolhoz_collective_history` WHERE `id_user`=4')['n']]);
}
