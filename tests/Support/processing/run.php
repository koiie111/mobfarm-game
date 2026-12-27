<?php
namespace ProcessingHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function csrf_check(): void {}
    function csrf_q(): string { return ''; }
    function hsc($value): string { return (string)$value; }
    function db_querll($sql, array $params = []) { return \db_query($sql, $params); }
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    require __DIR__ . '/../../../inc/lib/action_token.php';
    session_start();
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `nick` VARCHAR(30), `med` INT, `zkl` DECIMAL(65,0)) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3, 'synthetic', 100, 20)");
    $GLOBALS['ku']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
    $ku =& $GLOBALS['ku'];
    if (($argv[2] ?? '') === 'wide') \db_exec('UPDATE `kolhoz_user` SET `zkl`=? WHERE `id`=3', ['1'.str_repeat('0',39)]);
    if (($argv[2] ?? '') === 'overflow') \db_exec('UPDATE `kolhoz_user` SET `zkl`=? WHERE `id`=3', [str_repeat('9',65)]);
    if (($argv[2] ?? '') === 'balance') \db_query('UPDATE `kolhoz_user` SET `med` = 0 WHERE `id` = 3');
    if (($argv[2] ?? '') === 'keys') \db_query('UPDATE `kolhoz_user` SET `zkl` = 30 WHERE `id` = 3');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_action_claim` (`token_hash` BINARY(32) PRIMARY KEY, `user_id` INT UNSIGNED, `scope` VARCHAR(128), `expires` INT UNSIGNED) ENGINE=InnoDB');
    $_GET['processing']=$argv[1];
    $_GET['once']=\action_token_issue(3,'processing_honey');
    $source=file_get_contents(__DIR__ . '/../../../inc/processing.php');
    $source=str_replace(["include_once('inc/foot.php');", "require_once __DIR__ . '/lib/action_token.php';"], '', $source);
    ob_start();
    register_shutdown_function(function () {
        ob_end_clean();
        echo json_encode(\db_row('SELECT `med`, `zkl` FROM `kolhoz_user` WHERE `id` = 3'));
    });
    try { eval('namespace ProcessingHarness; ?>' . $source); } catch (\RuntimeException $e) {}
}
