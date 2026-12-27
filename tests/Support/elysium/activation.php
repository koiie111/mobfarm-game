<?php
namespace ElysiumActivationHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function csrf_check(): void {}
    function err_game($value): void {}
    function db_querll($sql, array $params = []) { return \db_query($sql, $params); }
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `level` INT, `euro` BIGINT, `elysium_open` INT) ENGINE=InnoDB');
    \db_query('INSERT INTO `kolhoz_user` VALUES (3, 35, 6000, 0)');
    $GLOBALS['ku']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
    $ku =& $GLOBALS['ku'];
    if (($argv[1] ?? '') === 'balance') \db_exec('UPDATE `kolhoz_user` SET `euro` = 1 WHERE `id` = 3');
    if (($argv[1] ?? '') === 'open') \db_exec('UPDATE `kolhoz_user` SET `elysium_open` = 1 WHERE `id` = 3');
    $_GET['activation']=1;
    $_SERVER['DOCUMENT_ROOT']='/unused';
    $source=file_get_contents(__DIR__ . '/../../../inc/elysium/elysium.php');
    $source=str_replace("include_once(\$doc_root.'/inc/foot.php');", '', $source);
    ob_start();
    register_shutdown_function(function () {
        ob_end_clean();
        echo json_encode(\db_row('SELECT `euro`, `elysium_open` FROM `kolhoz_user` WHERE `id` = 3'));
    });
    eval('namespace ElysiumActivationHarness; ?>' . $source);
}
