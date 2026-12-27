<?php
namespace HuntingExchangeHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function csrf_check(): void {}
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    $GLOBALS['ku'] = \db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
    $ku =& $GLOBALS['ku'];
    if (isset($argv[2])) \db_exec('UPDATE `kolhoz_user` SET `rating` = ? WHERE `id` = 3', [$argv[2]]);
    $_GET['action'] = $argv[1];
    $_SESSION = [];
    require_once __DIR__.'/../../../inc/lib/action_token.php';
    \db_query('CREATE TEMPORARY TABLE kolhoz_action_claim LIKE kolhoz_action_claim');
    session_start();
    $_POST['once'] = \action_token_issue(3, 'hunt_exchange');
    $source = file_get_contents(__DIR__ . '/../../../inc/oxota/prod_zver.php');
    $source = str_replace("include_once 'inc/foot.php';", '', $source);
    ob_start();
    eval('namespace HuntingExchangeHarness; ?>' . $source);
}
