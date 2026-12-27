<?php
namespace NickHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function csrf_field(): string { return ''; }
    function hsc($v): string { return (string)$v; }
    function strlen2($v): int { return strlen($v); }
    function err_game($v): void {}
    function no_rubies($v): void {}
    function my_esc($v): string { return \db_escape($v); }
    function update_ku($field,$value) { \db_exec("UPDATE `kolhoz_user` SET `$field` = ? WHERE `id`=3", [$value]); return $value; }
    function minus_rubies($amount) { return \wallet_adjust(3, 'rubies', $amount, -1); }
    function db_querll($sql,array $params=[]) {
        $result=\db_query($sql,$params);
        if (!empty($GLOBALS['nick_race']) && str_starts_with($sql, 'SELECT COUNT(*) FROM `kolhoz_user`')) {
            $GLOBALS['nick_race']=false;
            \db_query("INSERT INTO `kolhoz_user` VALUES (4, 'NewName', '0')");
        }
        return $result;
    }
    require dirname(__DIR__) . '/test_db_guard.php';
    require __DIR__.'/../../../inc/db.php';
    require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `nick` VARCHAR(30), `rubies` VARCHAR(100), UNIQUE KEY `unique_nick` (`nick`)) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3, 'OldName', '500')");
    $GLOBALS['ku']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $ku =& $GLOBALS['ku']; $ku['mdp']='token';
    $mode=$argv[1] ?? '';
    $GLOBALS['nick_race']=$mode === 'race';
    if ($mode === 'balance') \db_query("UPDATE `kolhoz_user` SET `rubies`='1' WHERE `id`=3");
    if ($mode === 'taken') \db_query("INSERT INTO `kolhoz_user` VALUES (4, 'NewName', '0')");
    if ($mode === 'fail') \db_query("ALTER TABLE `kolhoz_user` ADD CONSTRAINT `nick_test` CHECK (`nick` <> 'NewName')");
    $_POST=['nick'=>'NewName','mdp'=>'token']; $_SESSION=[];
    require_once __DIR__.'/../../../inc/lib/action_token.php';
    \db_query('CREATE TEMPORARY TABLE kolhoz_action_claim LIKE kolhoz_action_claim');
    session_start();
    $_POST['once'] = \action_token_issue(3, 'change_nickname');
    $source=file_get_contents(__DIR__.'/../../../inc/change_nick.php');
    $source=str_replace("include_once 'inc/foot.php';", '', $source);
    ob_start();
    register_shutdown_function(function () { ob_end_clean(); echo json_encode(\db_row('SELECT `nick`, `rubies` FROM `kolhoz_user` WHERE `id`=3')); });
    try { eval('namespace NickHarness; ?>'.$source); } catch (\RuntimeException $e) {}
}
