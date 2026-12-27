<?php
namespace PetEconomyHarness {
    function action_token_consume_tx($uid,$scope,$token) { return true; } function action_token_issue($uid,$scope) { return 'synthetic'; } function csrf_check() {} function csrf_q() { return ''; } function csrf_field() { return ''; } function hsc($s) { return (string)$s; }
    function time_left($s) { return (string)$s; } function my_esc($s) { return \db_escape($s); } function db_querll($s,array $p=[]) { return \db_query($s,$p); }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `rubies` VARCHAR(100)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `Grey_Pet` (`id` INT PRIMARY KEY, `id_user` INT, `id_pet` BIGINT, `rating` INT, `water` INT, `corm` INT, `level` INT, `name` VARCHAR(100), `cubok` VARCHAR(110), `time_corm` INT, `time_water` INT, `brak` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `Grey_Pet_Zags` (`id` INT PRIMARY KEY, `id_user` INT) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'6000')");
    \db_query("INSERT INTO `Grey_Pet` VALUES (1,3,1,0,10,10,1,'old','0',0,0,0)");
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $mode=$argv[1] ?? ''; $time=time();
    if (str_contains($mode,'low')) \db_query("UPDATE `kolhoz_user` SET `rubies`='5' WHERE `id`=3");
    if (str_contains($mode,'threshold')) \db_exec('UPDATE `kolhoz_user` SET `rubies`=? WHERE `id`=3', [str_starts_with($mode,'name') ? '1000' : '5000']);
    if ($mode === 'feed_notready') \db_exec('UPDATE `Grey_Pet` SET `time_corm`=? WHERE `id`=1', [$time+1000]);
    if (str_contains($mode,'fail')) \db_query('ALTER TABLE `Grey_Pet` ADD CONSTRAINT `pet_rating_limit` CHECK (`rating`=0)');
    $action=str_starts_with($mode,'name')?'name':(str_starts_with($mode,'feed')?'corm':'water'); $_GET=[$action=>1,'once'=>'synthetic']; $_POST=$action==='name'?['name'=>'new']:[]; $_SESSION=[];
    $source=file_get_contents(__DIR__.'/../../../inc/Pet/index.php'); $source=str_replace("include_once 'inc/foot.php';",'', $source); $source=str_replace('exit;', 'throw new \\RuntimeException("probe exit");', $source);
    ob_start(); try { eval('namespace PetEconomyHarness; ?>'.$source); } catch (\RuntimeException $e) {} ob_end_clean();
    echo json_encode([\db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `name` FROM `Grey_Pet` WHERE `id`=1'),\db_val('SELECT `rating` FROM `Grey_Pet` WHERE `id`=1'),\db_val('SELECT `time_corm` FROM `Grey_Pet` WHERE `id`=1'),\db_val('SELECT `time_water` FROM `Grey_Pet` WHERE `id`=1')]);
}
