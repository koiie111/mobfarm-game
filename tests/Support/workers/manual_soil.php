<?php
namespace ManualSoilHarness {
    function action_token_consume_tx($uid,$scope,$token) { return true; } function cellar_fill_initial_locked($uid) {}
    function csrf_check() {} function passgen() { return 'test'; } function update_mc($n) {} function db_querll($s,array $p=[]) { return \db_query($s,$p); }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php'; require __DIR__.'/../../../inc/lib/sale_decimal.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    $mode=$argv[1]; $cellar=str_starts_with($mode,'cellar'); $all=str_contains($mode,'all'); $time=time();
    $table=$cellar?'kolhoz_polka2':'kolhoz_ground'; $suffix=$cellar?'2':'';
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `money` VARCHAR(100), `rating` VARCHAR(100), `level` INT, `soiler` INT, `soiler2` INT, `last_soil` INT, `last_soil2` INT, `agronom` INT) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `$table` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant$suffix` INT, `soil$suffix` ENUM('0','1'), `time` INT, `time_soil$suffix` INT) ENGINE=InnoDB");
    \db_query("CREATE TEMPORARY TABLE `kolhoz_soil$suffix` (`id` INT PRIMARY KEY, `cena` INT, `rating` INT, `time` INT, `level` INT) ENGINE=InnoDB");
    \db_query("CREATE TEMPORARY TABLE `kolhoz_plant$suffix` (`id` INT PRIMARY KEY) ENGINE=InnoDB");
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'200','1000',10,1,1,1,1,20)");
    \db_exec("INSERT INTO `$table` VALUES (1,3,5,'0',?,0),(2,3,5,'0',?,0)",[$time+10000,$time+10000]);
    \db_query("INSERT INTO `kolhoz_soil$suffix` VALUES (1,10,2,600,1)"); \db_query("INSERT INTO `kolhoz_plant$suffix` VALUES (5)");
    if (str_contains($mode,'fieldzero')) \db_query("UPDATE `kolhoz_user` SET `last_soil`=0 WHERE `id`=3");
    if (str_contains($mode,'unknown')) \db_query("UPDATE `$table` SET `id_plant$suffix`=999 WHERE id=".($all?2:1));
    $unknownBefore = str_contains($mode,'unknown') ? \db_row("SELECT * FROM `$table` WHERE id=".($all?2:1)) : null;
    if (str_contains($mode,'low')) \db_query("UPDATE `kolhoz_user` SET `money`='1' WHERE `id`=3");
    if (str_contains($mode,'fail_ground')) \db_query("ALTER TABLE `$table` ADD CONSTRAINT `soil_limit` CHECK (`soil$suffix`='0')");
    if (str_contains($mode,'fail_rating')) \db_query("ALTER TABLE `kolhoz_user` ADD CONSTRAINT `rating_limit` CHECK (`rating`='1000')");
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $mc=null; $mcu=null; $_SESSION=[]; $soiler_act=0; $soiler2_act=0;
    if (str_contains($mode,'strict')) { unset($soiler2_act); set_error_handler(static function ($severity, $message, $file, $line) { throw new \ErrorException($message, 0, $severity, $file, $line); }); }
    $name=$cellar?($all?'soil_all2':'soil2'):($all?'soil_all':'soil'); $_GET=[$cellar?'mycellar':'myfarm'=>1,$name=>1,'select'=>1];
    require_once __DIR__.'/../../../inc/lib/experience.php';
    $helper=file_get_contents(__DIR__.'/../../../inc/lib/manual_soil.php');
    $helper=str_replace("require_once __DIR__ . '/experience.php';",'', $helper);
    eval('namespace ManualSoilHarness; ?>'.str_replace('declare(strict_types=1);', '', $helper));
    $source=file_get_contents(__DIR__.'/../../../inc/lib/bed_soil.php');
    $source=preg_replace('~require_once __DIR__\..*?;~', '', $source);
    $source=str_replace("include_once 'inc/foot.php';",'', $source);
    eval('namespace ManualSoilHarness; ?>'.str_replace('declare(strict_types=1);', '', $source));
    $cfg=['route'=>$cellar?'mycellar':'myfarm','suffix'=>$suffix,'prefix'=>$cellar?'cellar':'farm','cellar'=>$cellar,'pond'=>false];
    $effects=[];
    if (isset($soiler_act)) $effects['soiler_act']=$soiler_act;
    if (isset($soiler2_act)) $effects['soiler2_act']=$soiler2_act;
    ob_start(); register_shutdown_function(function () use ($table,$suffix,$unknownBefore,$all) { ob_end_clean(); $values=[\db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id`=3'),\db_val("SELECT COUNT(*) FROM `$table` WHERE `soil$suffix` = '1'"),\db_val('SELECT `agronom` FROM `kolhoz_user` WHERE `id`=3')]; if ($unknownBefore !== null) $values[] = $unknownBefore === \db_row("SELECT * FROM `$table` WHERE id=".($all?2:1)); echo json_encode($values); });
    try { bed_soil_apply($cfg,$ku,$time,$effects,$all?null:1,1); } catch (\Throwable $e) {}
}
