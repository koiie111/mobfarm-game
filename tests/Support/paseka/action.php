<?php
namespace PasekaHarness {
    function csrf_check() {} function csrf_q() { return ''; } function time_left($s) { return (string)$s; }
    function cp_belts($n) { return $n+1; } function update_mc($n) {}
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php'; require __DIR__.'/../../../inc/functions.php'; require __DIR__.'/../../../inc/lib/action_token.php';
    session_start();
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `level` INT, `rubies` VARCHAR(100), `zkl` VARCHAR(100), `euro` VARCHAR(100), `med` INT, `rating` VARCHAR(100), `paseka_time` INT UNSIGNED) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_paseka_belts` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT NOT NULL DEFAULT 0, `product` TINYINT NOT NULL DEFAULT 0, `start_time` INT UNSIGNED NOT NULL DEFAULT 0, `end_time` INT UNSIGNED NOT NULL DEFAULT 0, `acceleration` TINYINT NOT NULL DEFAULT 0, `results` DECIMAL(65,0) NOT NULL DEFAULT 0) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_action_claim` (`token_hash` BINARY(32) PRIMARY KEY, `user_id` INT NOT NULL, `scope` VARCHAR(128) NOT NULL, `expires` INT NOT NULL) ENGINE=InnoDB');
    $now=time(); \db_exec("INSERT INTO `kolhoz_user` VALUES (3,30,'1000','10','10',0,'10',?)",[$now+20000]);
    $mode=$argv[1] ?? '';
    $product=in_array($mode,['accel','accel_low','extract','extract_repeat','extract_fail','extract_collective_fail','extract_collective'],true) ? 1 : 0;
    $end=in_array($mode,['extract','extract_repeat','extract_fail','extract_collective_fail','extract_collective'],true) ? $now-1 : $now+10000;
    \db_exec('INSERT INTO `kolhoz_paseka_belts` (`id`,`id_user`,`product`,`start_time`,`end_time`) VALUES (1,3,?,?,?)',[$product,$now-1000,$end]);
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku;
    if ($mode === 'pay_low') \db_query("UPDATE `kolhoz_user` SET `zkl`='1' WHERE `id`=3");
    if (in_array($mode,['product_low','accel_low'],true)) \db_query("UPDATE `kolhoz_user` SET `rubies`='1' WHERE `id`=3");
    if ($mode === 'new_low') \db_query("UPDATE `kolhoz_user` SET `euro`='1' WHERE `id`=3");
    if (str_starts_with($mode, 'extract')) \db_query("UPDATE `kolhoz_user` SET `med`=5, `rating`='1000' WHERE `id`=3");
    if ($mode === 'extract_fail') \db_query('ALTER TABLE `kolhoz_paseka_belts` ADD CONSTRAINT `paseka_extract_check` CHECK (`product`=1)');
    if ($mode === 'product_fail') \db_query('ALTER TABLE `kolhoz_paseka_belts` ADD CONSTRAINT `paseka_check` CHECK (`product`=0)');
    $action=match($mode) { 'pay','pay_low'=>'payment_alm', 'product','product_low','product_fail'=>'product', 'accel','accel_low'=>'acceleration', 'new','new_low'=>'new_belt', default=>'extraction' };
    $_GET=[$action=>1]; $_SESSION=[]; $mc=null; $mcu=null;
    if ($action === 'payment_alm') $_GET['once']=\action_token_issue(3, 'paseka_pay');
    if ($action === 'new_belt') $_GET['once']=\action_token_issue(3, 'paseka_buy_hive');
    if (in_array($action,['product','acceleration','extraction'],true)) $_GET['once']=\action_token_issue(3, 'paseka_hive');
    if (in_array($mode, ['extract_collective_fail','extract_collective'], true)) {
        \db_query('CREATE TEMPORARY TABLE `kolhoz_collective` (`id` INT PRIMARY KEY, `rating` DECIMAL(30,6)'.($mode === 'extract_collective_fail' ? ', CHECK (`rating`=0)' : '').') ENGINE=InnoDB');
        \db_query('CREATE TEMPORARY TABLE `kolhoz_collective_user` (`id` INT PRIMARY KEY, `id_user` INT, `id_collective` INT, `rating` DECIMAL(30,6)) ENGINE=InnoDB');
        \db_query('CREATE TEMPORARY TABLE `kolhoz_collective_rating` (`id_user` INT, `id_collective` INT, `count` DECIMAL(30,6), `time` INT) ENGINE=InnoDB');
        \db_query('INSERT INTO `kolhoz_collective` VALUES (7,0)'); \db_query('INSERT INTO `kolhoz_collective_user` VALUES (8,3,7,0)');
        $mc=['id'=>7,'rating'=>0]; $mcu=['id'=>8,'id_user'=>3,'id_collective'=>7,'rating'=>0];
    }
    $source=file_get_contents(__DIR__.'/../../../inc/paseka.php'); $source=str_replace("include_once('inc/foot.php');",'', $source);
    ob_start();
    register_shutdown_function(function () use ($now, $mode) {
        if ($mode === 'extract_repeat' && function_exists('paseka_extract')) \paseka_extract(3, 1, time(), false, [], $_GET['once']);
        ob_end_clean(); $user=\db_row('SELECT `rubies`,`zkl`,`euro`,`med`,`rating`,`paseka_time` FROM `kolhoz_user` WHERE `id`=3');
        $user['paseka_time']=(string)((int)$user['paseka_time']-$now);
        $user['bee']=\db_row('SELECT `product`,`acceleration`,`results` FROM `kolhoz_paseka_belts` WHERE `id`=1');
        if ($mode === 'extract_collective') { $user['ct_rating']=\db_val('SELECT `rating` FROM `kolhoz_collective` WHERE `id`=7'); $user['log']=\db_val('SELECT COUNT(*) FROM `kolhoz_collective_rating`'); }
        $user['hives']=\db_val('SELECT COUNT(*) FROM `kolhoz_paseka_belts` WHERE `id_user`=3'); echo json_encode($user);
    });
    try { eval('namespace PasekaHarness; ?>'.$source); } catch (\RuntimeException $e) {}
}
