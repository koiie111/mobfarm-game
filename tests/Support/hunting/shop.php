<?php
namespace HuntingShopHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function csrf_check(): void {}
    function csrf_q(): string { return ''; }

    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    $GLOBALS['ku'] = \db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
    $ku =& $GLOBALS['ku'];
    if (isset($argv[2])) {
        \db_exec('UPDATE `kolhoz_user` SET `rubies` = ?, `money` = ? WHERE `id` = 3', [(int)$argv[2], (int)$argv[2]]);
    }
    $_GET['action'] = $argv[1];
    require_once __DIR__.'/../../../inc/lib/action_token.php';
    \db_query('CREATE TEMPORARY TABLE kolhoz_action_claim LIKE kolhoz_action_claim');
    session_start();
    $_GET['once'] = \action_token_issue(3, 'hunt_ammo');
    $source = file_get_contents(__DIR__ . '/../../../inc/oxota/pokypka.php');
    $source = str_replace("include_once 'inc/foot.php';", '', $source);
    ob_start();
    eval('namespace HuntingShopHarness; ?>' . $source);
}
