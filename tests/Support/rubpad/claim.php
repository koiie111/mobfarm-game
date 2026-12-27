<?php
namespace RubpadHarness {
    function time() { return $GLOBALS['fixed_now'] ?? \time(); }
    function csrf_check() {} function csrf_field() { return ''; }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `rubies` VARCHAR(100)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_podarok` (`user_id` INT PRIMARY KEY, `last_auth` INT, `stage` INT) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'100')"); $GLOBALS['fixed_now']=time(); $now=time(); $mode=$argv[1] ?? '';
    if ($mode !== 'new') \db_exec('INSERT INTO `kolhoz_podarok` (`user_id`,`last_auth`,`stage`) VALUES (3,?,?)',[$now-($mode === 'boundary' ? 84600 : 84601), $mode === 'seventh' ? 7 : 3]);
    if ($mode === 'fail') \db_query('ALTER TABLE `kolhoz_podarok` ADD CONSTRAINT `rubpad_stage_check` CHECK (`stage`=3)');
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $_GET=$mode === 'view' ? [] : ['take'=>1]; $_SESSION=[];
    require_once __DIR__.'/../../../inc/lib/action_token.php';
    \db_query('CREATE TEMPORARY TABLE kolhoz_action_claim LIKE kolhoz_action_claim');
    session_start();
    $_GET['once'] = \action_token_issue(3, 'rubpad');
    $source=file_get_contents(__DIR__.'/../../../inc/rubpad.php'); $source=str_replace("include_once 'inc/foot.php';",'', $source);
    ob_start(); try { eval('namespace RubpadHarness; ?>'.$source); if ($mode === 'repeat') eval('namespace RubpadHarness; ?>'.$source); } catch (\RuntimeException $e) {} $html=ob_get_clean();
    $gift=\db_row('SELECT `last_auth`,`stage` FROM `kolhoz_podarok` WHERE `user_id`=3 LIMIT 1');
    echo json_encode([\db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id`=3'),$gift['stage'],(int)$gift['last_auth'] >= $now?'recent':'old',\db_val('SELECT COUNT(*) FROM `kolhoz_podarok` WHERE `user_id`=3'),str_contains($html,'?rubpad&take')]);
}
