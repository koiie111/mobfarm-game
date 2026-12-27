<?php
namespace ArenaShopHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function csrf_check(): void {}
    function csrf_q(): string { return ''; }
    function k_page($count, $size) { return 1; }
    function page($pages) { return 1; }
    function hsc($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
    function no_rubies($value): void {}
    function msg_game($value): void {}
    function minus_rubies($amount) { return \wallet_adjust((int)$GLOBALS['ku']['id'], 'rubies', $amount, -1); }
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    require __DIR__ . '/../../../inc/lib/action_token.php'; session_start();
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    $GLOBALS['ku'] = \db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
    $ku =& $GLOBALS['ku'];
    if (isset($argv[1])) \db_exec('UPDATE `kolhoz_user` SET `rubies` = ? WHERE `id` = 3', [(int)$argv[1]]);
    $_GET['select'] = 5;
    $_GET['once'] = \action_token_issue(3,'arena_buy_plant');
    $set = ['p_str' => 10];
    $source = file_get_contents(__DIR__ . '/../../../inc/arena/buy_plant.php');
    $source = str_replace(["include_once 'inc/foot.php';","require_once __DIR__ . '/../lib/action_token.php';"], '', $source);
    ob_start();
    eval('namespace ArenaShopHarness; ?>' . $source);
    \db_exec('DELETE FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$_GET['once'])]);
}
