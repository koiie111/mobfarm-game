<?php
namespace ManualWaterHarness {
    function csrf_check() {} function passgen() { return 'test'; } function update_mc($n) {} function db_querll($s,array $p=[]) { return \db_query($s,$p); }
    require_once __DIR__.'/../../../inc/lib/cellar_initialization.php';
    require_once __DIR__.'/../../../inc/lib/pond_initialization.php';
    require_once __DIR__.'/../../../inc/lib/beds.php';
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php'; require __DIR__.'/../../../inc/lib/action_token.php';
    session_start();
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    $mode=$argv[1]; $cellar=str_starts_with($mode,'cellar'); $pond=str_starts_with($mode,'pond'); $all=str_contains($mode,'all'); $time=time();
    $table=$pond?'kolhoz_ground_f':($cellar?'kolhoz_polka2':'kolhoz_ground'); $suffix=$cellar?'2':'';
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `rating` VARCHAR(100), `irregate` INT, `irregate_f` INT, `level` INT, `vodoley` INT, `cook_mas` INT) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `$table` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `cultivator$suffix` INT DEFAULT 0, `id_plant$suffix` INT, `soil$suffix` ENUM('0','1'), `time` INT, `time_water$suffix` INT, `time_soil$suffix` INT) ENGINE=InnoDB");
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'1000',1,1,99,20,30)");
    \db_exec("INSERT INTO `$table` (`id`,`id_user`,`id_plant$suffix`,`soil$suffix`,`time`,`time_water$suffix`,`time_soil$suffix`) VALUES (1,3,5,'1',?,0,0),(2,3,5,'1',?,0,0)",[$time+10000,$time+10000]);
    if (str_contains($mode,'fail_ground')) \db_query("ALTER TABLE `$table` ADD CONSTRAINT `water_limit` CHECK (`time_water$suffix`=0)");
    if (str_contains($mode,'fail_rating')) \db_query("ALTER TABLE `kolhoz_user` ADD CONSTRAINT `rating_limit` CHECK (`rating`='1000')");
    \db_query('CREATE TEMPORARY TABLE kolhoz_action_claim (token_hash BINARY(32) PRIMARY KEY,user_id INT,scope VARCHAR(128),expires BIGINT) ENGINE=InnoDB');
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $mc=null; $mcu=null; $_SESSION=[];
    $name=$cellar?($all?'water_all2':'water2'):($all?'water_all':'water'); $_GET=[$pond?'f_myfarm':($cellar?'mycellar':'myfarm')=>1,$name=>1];
    $_GET['once']=\action_token_issue(3,($pond?'pond':($cellar?'cellar':'farm')).'_water_'.($all?'all':'single'));
    if (str_contains($mode,'missing')) unset($_GET['once']);
    if (str_contains($mode,'scope')) $_SESSION['action_tokens'][$_GET['once']]['scope']='other';
    $waterNonce=$_GET['once'] ?? null;
    require_once __DIR__.'/../../../inc/lib/experience.php';
    foreach (['manual_water.php','manual_pond_water.php','bed_water.php'] as $lib) {
        $helper=file_get_contents(__DIR__.'/../../../inc/lib/'.$lib);
        $helper=preg_replace('/^require_once .*;\n/m','',$helper);
        $helper=str_replace('declare(strict_types=1);','',$helper);
        if (str_contains($mode,'cycle')) $helper=str_replace('exit;','return;',$helper);
        eval('declare(strict_types=1); namespace ManualWaterHarness; ?>'.$helper);
    }
    $source=file_get_contents(__DIR__.'/../../../inc/'.($pond?'f_myfarm/':'').$name.'.php');
    $source=preg_replace('/^require_once .*;\n/m','',$source);
    ob_start(); register_shutdown_function(function () use ($table,$suffix,$waterNonce,$mode) { ob_end_clean(); $result=[\db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id`=3'),\db_val("SELECT COUNT(*) FROM `$table` WHERE `time_water$suffix` > 0"),\db_val('SELECT `vodoley` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `cook_mas` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT COUNT(*) FROM kolhoz_action_claim'),isset($_SESSION['action_tokens'][$waterNonce ?? '']),\db_val("SELECT COUNT(*) FROM `$table`")]; if (str_contains($mode,'cycle')) $result=array_merge($result,$GLOBALS['waterCycle']); echo json_encode($result); });
    try {
        if (str_contains($mode,'cycle')) $source=str_replace('exit;','return;',$source);
        eval('namespace ManualWaterHarness; ?>'.$source);
        if (str_contains($mode,'cycle')) {
            \db_exec("UPDATE `$table` SET `time_water$suffix`=0,`time`=?",[$time+10000]);
            $before=\db_all("SELECT * FROM `$table` ORDER BY id");
            $rating=\db_val('SELECT rating FROM kolhoz_user WHERE id=3');
            http_response_code(200); eval('namespace ManualWaterHarness; ?>'.$source);
            $GLOBALS['waterCycle']=[http_response_code(),$before===\db_all("SELECT * FROM `$table` ORDER BY id") && $rating===\db_val('SELECT rating FROM kolhoz_user WHERE id=3')];
            $_GET['once']=\action_token_issue(3,($pond?'pond':($cellar?'cellar':'farm')).'_water_'.($all?'all':'single'));
            http_response_code(200); eval('namespace ManualWaterHarness; ?>'.$source);
        }
    } catch (\Throwable $e) {}
}
