<?php
require $GLOBALS['cron_source_root'] . '/tests/Support/test_db_guard.php';
require $GLOBALS['cron_source_root'] . '/inc/db.php';
db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
$keys = ['time_drakon','time_yastreb','time_shmel','hydropinics_time','hydropinics_type','scarecrow_time','vetriak_time','seeder_f','harvester_f','soiler_f','irregate_f','cultivator_f','seeder','seeder2','fooder2','harvester','harvester2','soiler','flowerbed','irregate','conveyor','conveyor2','conveyor3','fooder','cultivator','seeder_sh','harvester_sh','soiler_sh','irregate_sh','cultivator_sh'];
$columns=implode(', ', array_map(fn($key) => '`'.$key.'` INT DEFAULT 0', $keys));
db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `gardener` INT, `garden_time` INT, `rating` VARCHAR(100), `money` VARCHAR(100), `vodoley` INT, `sadovod` INT DEFAULT 0, `agronom` INT DEFAULT 0, `last_plant` INT, `last_soil` INT DEFAULT 1, '.$columns.') ENGINE=InnoDB');
db_query("CREATE TEMPORARY TABLE `kolhoz_ground` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant` INT, `time_water` INT, `time` INT, `soil` ENUM('0','1'), `time_soil` INT, `cultivator` ENUM('0','1')) ENGINE=InnoDB");
db_query('CREATE TEMPORARY TABLE `kolhoz_plant` (`id` INT PRIMARY KEY, `cena` INT, `rating` INT, `time_soil` INT, `time` INT, `count` INT) ENGINE=InnoDB');
db_query('CREATE TEMPORARY TABLE `kolhoz_soil` (`id` INT PRIMARY KEY, `cena` INT, `rating` INT, `time` INT) ENGINE=InnoDB');
db_query('INSERT INTO `kolhoz_plant` VALUES (1, 50, 2, 600, 6000, 10)');
db_query("CREATE TEMPORARY TABLE `kolhoz_warehouse` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `id_plant` INT, `count` INT, `arena` ENUM('0','1'), `shop` TINYINT NULL) ENGINE=InnoDB");
db_query('CREATE TEMPORARY TABLE `kolhoz_journal` (`id_user` INT, `works` VARCHAR(100), `garden` VARCHAR(100), `time` INT) ENGINE=InnoDB');
$gos=['id_plant'=>0, 'type'=>'']; $mc=null;
db_query('INSERT INTO `kolhoz_soil` VALUES (1, 50, 2, 600)');
db_exec('INSERT INTO `kolhoz_user` (`id`, `gardener`, `garden_time`, `rating`, `money`, `vodoley`, `last_plant`) VALUES (3, ?, ?, 100, 100, 0, 1)', [(int)substr($GLOBALS['cron_script'], 1), time()+10000]);
if (in_array($GLOBALS['cron_mode'], ['soil', 'soil_ok'], true)) {
    db_exec("INSERT INTO `kolhoz_ground` VALUES (1, 3, 1, ?, ?, '0', 0, '0'), (2, 3, 1, ?, ?, '0', 0, '0')", [time()+1000, time()+10000, time()+1000, time()+10000]);
} elseif ($GLOBALS['cron_mode'] === 'cultivate') {
    db_exec("INSERT INTO `kolhoz_ground` VALUES (1, 3, 0, 0, 0, '0', 0, '0'), (2, 3, 0, 0, 0, '0', 0, '0')");
} elseif (in_array($GLOBALS['cron_mode'], ['plant', 'plant_ok'], true)) {
    db_exec("INSERT INTO `kolhoz_ground` VALUES (1, 3, 0, 0, 0, '0', 0, '1'), (2, 3, 0, 0, 0, '0', 0, '1')");
} elseif (str_starts_with($GLOBALS['cron_mode'], 'harvest_')) {
    db_exec("INSERT INTO `kolhoz_ground` VALUES (1, 3, 1, 0, 0, '0', 0, '0'), (2, 3, 1, 0, 0, '0', 0, '0')");
    if ($GLOBALS['cron_mode'] === 'harvest_fail_journal') db_query('ALTER TABLE `kolhoz_journal` ADD CONSTRAINT `journal_limit` CHECK (`id_user`=0)');
    if ($GLOBALS['cron_mode'] === 'harvest_fail') db_query("ALTER TABLE `kolhoz_ground` ADD CONSTRAINT `harvest_limit` CHECK (`id_plant`=1)");
    if ($GLOBALS['cron_mode'] === 'harvest_unknown') db_exec("INSERT INTO `kolhoz_warehouse` SET `id_user`=3, `id_plant`=1, `count`=5, `arena`='0', `shop`=NULL");
} else {
    db_exec("INSERT INTO `kolhoz_ground` VALUES (1, 3, 1, 0, ?, '1', 0, '0'), (2, 3, 1, 0, ?, '1', 0, '0')", [time()+10000, time()+10000]);
}
register_shutdown_function(function () {
    $row=db_row('SELECT `rating`, `money`, `vodoley`, `agronom`, `sadovod` FROM `kolhoz_user` WHERE `id` = 3');
    $origin=db_row('SELECT `count`,`shop` FROM `kolhoz_warehouse` WHERE `id_user`=3 LIMIT 1');
    $row['stock']=$origin;
    $row['watered']=(int)db_val('SELECT COUNT(*) FROM `kolhoz_ground` WHERE `time_water` > 0');
    $row['planted']=(int)db_val('SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_plant` > 0');
    $row['cultivated']=(int)db_val("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `cultivator` = '1'");
    $row['fertilized']=(int)db_val("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `soil` = '1'");
    echo json_encode($row);
});
