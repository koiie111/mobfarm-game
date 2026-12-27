<?php
require dirname(__DIR__).'/test_db_guard.php';
if (getenv('MIGRATED_ECONOMY_TEST') !== '1') throw new RuntimeException('Нужна отдельная мигрированная тестовая БД');
require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
require __DIR__.'/../../../inc/functions.php'; require __DIR__.'/../../../inc/lib/manual_ground_purchase.php';
require __DIR__.'/../../../inc/lib/manual_seat.php'; require __DIR__.'/../../../inc/lib/manual_soil.php';
require __DIR__.'/../../../inc/lib/manual_pet_food.php'; require __DIR__.'/../../../inc/lib/manual_tree_food.php';
require __DIR__.'/../../../inc/lib/manual_water.php'; require __DIR__.'/../../../inc/lib/manual_cultivate.php'; require __DIR__.'/../../../inc/lib/manual_harvest.php';
$mcu=null; $mc=null;
if (!db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test')) throw new RuntimeException('Не удалось подключиться');
$uid=1900000000+random_int(0,10000000); $plantId=$uid; $soilId=$uid; $groundId=$uid; $time=1700000000;
function must(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
try {
    must(db_exec("INSERT INTO `kolhoz_user` SET `id`=?, `nick`=?, `password`='fixture', `status`='0', `money`=200, `rubies`=200, `rating`=1000, `level`=10, `day_rating`=20, `agronom`=20, `soiler`=1, `cultivator`=1, `irregate`=1", [$uid,'sc_'.$uid])===1,'fixture user');
    must(db_exec("INSERT INTO `kolhoz_plant` SET `id`=?, `name`='fixture', `cena`=10, `rating`=2, `time`=10000, `time_soil`=600, `level`=1, `count`=10",[$plantId])===1,'fixture plant');
    must(db_exec("INSERT INTO `kolhoz_soil` SET `id`=?, `name`='fixture', `cena`=10, `rating`=2, `time`=600, `level`=1",[$soilId])===1,'fixture soil');
    must(db_exec("INSERT INTO `kolhoz_ground` SET `id`=?, `id_user`=?, `id_plant`=0, `cultivator`='1', `soil`='0', `time`=0",[$groundId,$uid])===1,'fixture ground');
    $ku=db_row('SELECT * FROM `kolhoz_user` WHERE `id`=?',[$uid]); $GLOBALS['ku'] =& $ku;
    $plant=db_row('SELECT * FROM `kolhoz_plant` WHERE `id`=?',[$plantId]); $soil=db_row('SELECT * FROM `kolhoz_soil` WHERE `id`=?',[$soilId]);
    [$worked]=manual_seat($uid,false,$groundId,$time,$plant,10,2,$time+10000); must($worked,'real seat');
    db_exec('UPDATE `kolhoz_ground` SET `time_soil`=0 WHERE `id`=?',[$groundId]);
    [$worked]=manual_soil($uid,false,$groundId,$time,$soil,2,600); must($worked,'real soil');
    db_exec('UPDATE `kolhoz_ground` SET `time_water`=0 WHERE `id`=?',[$groundId]);
    [$worked]=manual_water($uid,false,$groundId,$time,5,1800,0); must($worked,'real water');
    $g2=$groundId+1;
    must(db_exec("INSERT INTO `kolhoz_ground` SET `id`=?, `id_user`=?, `id_plant`=0, `cultivator`='0', `soil`='0', `time`=0",[$g2,$uid])===1,'fixture second ground');
    [$worked]=manual_cultivate($uid,false,$g2,$time,1); must($worked,'real cultivate');
    db_exec('UPDATE `kolhoz_ground` SET `time`=? WHERE `id`=?',[$time-1,$groundId]);
    [$worked,$harvest]=manual_farm_harvest($uid,$groundId,$time,[],[],null,false); must($worked && $harvest===10,'real harvest');
    must(db_exec("INSERT INTO `kolhoz_plant2` SET `id`=?, `name`='fixture', `cena`=10, `rating`=2, `time`=10000, `time_soil2`=600, `level`=1, `count`=10",[$plantId])===1,'fixture cellar plant');
    must(db_exec("INSERT INTO `kolhoz_soil2` SET `id`=?, `name`='fixture', `cena`=10, `rating`=2, `time`=600, `level`=1",[$soilId])===1,'fixture cellar soil');
    must(db_exec("INSERT INTO `kolhoz_polka2` SET `id`=?, `id_user`=?, `id_plant2`=0, `cultivator2`='1', `soil2`='0', `time`=0",[$groundId,$uid])===1,'fixture cellar ground');
    $plant2=db_row('SELECT * FROM `kolhoz_plant2` WHERE `id`=?',[$plantId]); $soil2=db_row('SELECT * FROM `kolhoz_soil2` WHERE `id`=?',[$soilId]);
    [$worked]=manual_seat($uid,true,$groundId,$time,$plant2,10,2,$time+10000); must($worked,'real cellar seat');
    db_exec('UPDATE `kolhoz_polka2` SET `time_soil2`=0 WHERE `id`=?',[$groundId]);
    [$worked]=manual_soil($uid,true,$groundId,$time,$soil2,2,600); must($worked,'real cellar soil');
    db_exec('UPDATE `kolhoz_user` SET `soiler2`=1 WHERE `id`=?',[$uid]);
    db_exec("UPDATE `kolhoz_polka2` SET `soil2`='0', `time_soil2`=0 WHERE `id`=?",[$groundId]);
    [$worked]=manual_soil($uid,true,null,$time,$soil2,2,600); must($worked,'real bulk cellar soil');
    must(db_exec("INSERT INTO `kolhoz_pet` SET `id`=?, `name`='fixture', `cena`=10, `money`=10, `rating`=2, `level`=1",[$plantId])===1,'fixture pet');
    must(db_exec("INSERT INTO `kolhoz_tree` SET `id`=?, `name`='fixture', `cena`=10, `money`=10, `rating`=2, `level`=1",[$plantId])===1,'fixture tree');
    must(db_exec("INSERT INTO `kolhoz_petground` SET `id`=?, `id_user`=?, `id_pet`=?, `level`=1, `time`=?",[$groundId,$uid,$plantId,$time])===1,'fixture pet ground');
    must(db_exec("INSERT INTO `kolhoz_treeground` SET `id`=?, `id_user`=?, `id_pet`=?, `level`=1, `time`=?",[$groundId,$uid,$plantId,$time])===1,'fixture tree ground');
    $stockId=(int)db_val('SELECT `id` FROM `kolhoz_warehouse` WHERE `id_user`=? AND `id_plant`=?',[$uid,$plantId]);
    [$earned,$short]=manual_tree_food($uid,$groundId,$stockId,$time,[]); must(!$short && $earned==='2','real tree food');
    [$earned,$short]=manual_pet_food($uid,$groundId,$stockId,$time,[]); must(!$short && $earned==='2','real pet food');
    foreach ([$groundId+2,$groundId+3] as $slot) must(db_exec("INSERT INTO `kolhoz_ground` SET `id`=?, `id_user`=?, `id_plant`=0, `cultivator`='0', `soil`='0', `time`=0",[$slot,$uid])===1,'fixture extra ground');
    [$bought,$cost]=manual_ground_purchase($uid,'farm'); must($bought && $cost===10,'real ground purchase');
    $row=db_row('SELECT `money`, `rubies`, `rating`, `day_rating`, `agronom`, `sadovod`, `udob` FROM `kolhoz_user` WHERE `id`=?',[$uid]);
    must((float)$row['money']===160.0 && (float)$row['rubies']===180.0 && (float)$row['rating']===1020.0 && (float)$row['day_rating']===22.0 && (float)$row['agronom']===23.0 && (float)$row['sadovod']===10.0 && (float)$row['udob']===1.0,'real balances');
    must((int)db_val('SELECT `count` FROM `kolhoz_warehouse` WHERE `id_user`=? AND `id_plant`=?',[$uid,$plantId])===4,'real stock');
    echo "OK real migrated farm actions\n";
} finally {
    foreach (['kolhoz_warehouse','kolhoz_ground','kolhoz_polka2','kolhoz_petground','kolhoz_treeground'] as $table) db_exec("DELETE FROM `$table` WHERE `id_user`=?",[$uid]);
    db_exec('DELETE FROM `kolhoz_pet` WHERE `id`=?',[$plantId]); db_exec('DELETE FROM `kolhoz_tree` WHERE `id`=?',[$plantId]);
    db_exec('DELETE FROM `kolhoz_plant2` WHERE `id`=?',[$plantId]); db_exec('DELETE FROM `kolhoz_soil2` WHERE `id`=?',[$soilId]);
    db_exec('DELETE FROM `kolhoz_plant` WHERE `id`=?',[$plantId]); db_exec('DELETE FROM `kolhoz_soil` WHERE `id`=?',[$soilId]); db_exec('DELETE FROM `kolhoz_user` WHERE `id`=?',[$uid]);
}
