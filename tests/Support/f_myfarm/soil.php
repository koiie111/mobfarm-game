<?php
namespace { function update_mc($n) {} }
namespace PondSoilHarness {
    // Здесь проверяется экономика; настоящий claim и добор проверяют HTTP-тесты.
    function action_token_consume_tx($uid,$scope,$token) { return true; }
    function pond_fill_initial_locked($uid) {}
    function csrf_check() {} function passgen() { return 'test'; } function update_mc($n) {} function db_querll($s,array $p=[]) { return \db_query($s,$p); }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `money` VARCHAR(100), `rating` VARCHAR(100), `level` INT, `last_soil_f` INT, `soiler_f` INT) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `kolhoz_ground_f` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant` INT, `soil` ENUM('0','1'), `cultivator` ENUM('0','1'), `time` INT, `time_water` INT, `time_soil` INT) ENGINE=InnoDB");
    \db_query('CREATE TEMPORARY TABLE `kolhoz_korm` (`id` INT PRIMARY KEY, `level` INT, `cena` DECIMAL(65,0), `rating` INT, `time` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_fish` (`id` INT PRIMARY KEY, `name` VARCHAR(20)) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'100','100',30,5,1)");
    $time=time(); \db_exec("INSERT INTO `kolhoz_ground_f` VALUES (1,3,1,'0','1',?,0,0),(2,3,1,'0','1',?,0,0)",[$time+10000,$time+10000]);
    \db_query('INSERT INTO `kolhoz_korm` VALUES (5,1,10,2,600)'); \db_query("INSERT INTO `kolhoz_fish` VALUES (1,'test')");
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $mode=$argv[1] ?? '';
    \db_query("UPDATE `kolhoz_user` SET `money`='200',`rating`='1000' WHERE `id`=3");
    if (str_contains($mode,'low')) \db_query("UPDATE `kolhoz_user` SET `money`='1' WHERE `id`=3");
    if (str_contains($mode,'fail')) \db_query("ALTER TABLE `kolhoz_ground_f` ADD CONSTRAINT `pond_soil_limit` CHECK (`soil`='0')");
    if (str_contains($mode,'large')) { \db_query("UPDATE kolhoz_korm SET cena='9223372036854775808'"); \db_query("UPDATE kolhoz_user SET money='20000000000000000000'"); }
    $all=str_starts_with($mode,'all'); $action=$all?'soil_all':'soil'; $_GET=['f_myfarm'=>1,$action=>1]; if (!$all) $_GET['select']=5;
    $_SESSION=[]; $mc=null; $mcu=null; $soiler_f_act=0;
    require_once __DIR__.'/../../../inc/lib/sale_decimal.php';
    require_once __DIR__.'/../../../inc/lib/experience.php';
    $helper=file_get_contents(__DIR__.'/../../../inc/lib/manual_pond_soil.php');
    $helper=str_replace("require_once __DIR__ . '/experience.php';",'', $helper);
    eval('namespace PondSoilHarness; ?>'.str_replace('declare(strict_types=1);', '', $helper));
    $source=file_get_contents(__DIR__.'/../../../inc/lib/bed_soil.php');
    $source=preg_replace('~require_once __DIR__\..*?;~', '', $source);
    $source=str_replace("include_once 'inc/foot.php';",'', $source);
    eval('namespace PondSoilHarness; ?>'.str_replace('declare(strict_types=1);', '', $source));
    $cfg=['route'=>'f_myfarm','suffix'=>'','prefix'=>'pond','cellar'=>false,'pond'=>true];
    ob_start(); register_shutdown_function(function () { ob_end_clean(); echo json_encode([\db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id`=3'),\db_val("SELECT COUNT(*) FROM `kolhoz_ground_f` WHERE `soil`='1'")]); });
    try { bed_soil_apply($cfg,$ku,$time,['soiler_f_act'=>$soiler_f_act],$all?null:1,5); } catch (\RuntimeException $e) {}
}
