<?php
namespace TransferHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function csrf_field(): string { return ''; }
    function msg_game($v): void {}
    function no_money($v): void {}
    function no_rubies($v): void {}
    function no_zkl($v): void {}
    function no_euro($v): void {}
    function minus_money($v) { return \wallet_adjust(3, 'money', $v, -1); }
    function minus_rubies($v) { return \wallet_adjust(3, 'rubies', $v, -1); }
    function minus_zkl($v) { return \wallet_adjust(3, 'zkl', $v, -1); }
    function minus_euro($v) { return \wallet_adjust(3, 'euro', $v, -1); }
    function db_querll($sql, array $params = []) { return \db_query($sql, $params); }
    require dirname(__DIR__) . '/test_db_guard.php';
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    require __DIR__ . '/../../../inc/lib/action_token.php';
    session_start();
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `nick` VARCHAR(30), `pol` INT, `money` VARCHAR(100), `rubies` VARCHAR(100), `zkl` VARCHAR(100), `euro` VARCHAR(100)) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `kolhoz_mail` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `id_kont` INT, `msg` TEXT, `time` INT, `type` VARCHAR(5), `read` SET('0','1') DEFAULT '0') ENGINE=InnoDB");
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'sender',1,'1000','1000','1000','1000'),(4,'recipient',2,'100','100','100','100')");
    $GLOBALS['ku']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $ku =& $GLOBALS['ku']; $ku['mdp']='token';
    $GLOBALS['ank']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=4'); $ank =& $GLOBALS['ank'];
    $currency=$argv[1]; $mode=$argv[2] ?? ''; $amount=$argv[3] ?? '10';
    if ($mode === 'balance') \db_exec("UPDATE `kolhoz_user` SET `$currency` = 1 WHERE `id`=3");
    if ($mode === 'fee') \db_exec("UPDATE `kolhoz_user` SET `money` = 10 WHERE `id`=3");
    if ($mode === 'recipient') \db_exec("UPDATE `kolhoz_user` SET `$currency` = 200 WHERE `id`=4");
    if ($mode === 'fail') \db_exec('ALTER TABLE `kolhoz_mail` DROP `msg`');
    if ($mode === 'fraction') \db_exec("UPDATE `kolhoz_user` SET `money` = IF(`id`=3, '1000.25', '100.25')");
    if ($mode === 'precision') \db_exec("UPDATE `kolhoz_user` SET `money` = '1000.0000004' WHERE `id`=3");
    if ($mode === 'wide') \db_exec('UPDATE `kolhoz_user` SET `money` = ? WHERE `id`=3', ['1'.str_repeat('0', 59)]);
    if ($mode === 'integer') \db_exec('ALTER TABLE `kolhoz_user` MODIFY `money` DECIMAL(65,0)');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_action_claim` (`token_hash` BINARY(32) PRIMARY KEY, `user_id` INT UNSIGNED, `scope` VARCHAR(128), `expires` INT UNSIGNED) ENGINE=InnoDB');
    $_POST=['ok'=>1,'mdp'=>'token','sum'=>$amount,'once'=>\action_token_issue(3,'transfer:'.$currency.':4')]; $time=123;
    $file=['money'=>'perevod.php','rubies'=>'perevod2.php','zkl'=>'perevod3.php','euro'=>'perevod4.php'][$currency];
    $source=file_get_contents(__DIR__.'/../../../inc/'.$file);
    $source=str_replace("include_once 'inc/foot.php';", '', $source);
    ob_start();
    register_shutdown_function(function () use ($currency) {
        ob_end_clean();
        $row=['sender'=>(string)\db_val("SELECT `$currency` FROM `kolhoz_user` WHERE `id`=3"), 'recipient'=>(string)\db_val("SELECT `$currency` FROM `kolhoz_user` WHERE `id`=4")];
        $row['outgoing_read']=(string)\db_val("SELECT `read` FROM `kolhoz_mail` WHERE `type` = 'at' LIMIT 1");
        $row['mail']=(int)\db_val('SELECT COUNT(*) FROM `kolhoz_mail`');
        echo json_encode($row);
    });
    try {
        eval('namespace TransferHarness; ?>'.$source);
        if ($mode === 'twice') { $_POST['once']=\action_token_issue(3,'transfer:'.$currency.':4'); eval('namespace TransferHarness; ?>'.$source); }
    } catch (\RuntimeException $e) {}
}
