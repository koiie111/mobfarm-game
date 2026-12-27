<?php
// Реальный helper и временные InnoDB-таблицы; изменения после снимка управляемые.
require dirname(__DIR__).'/test_db_guard.php';
require __DIR__.'/../../../inc/db.php';
require __DIR__.'/../../../inc/lib/wallet.php';
require __DIR__.'/../../../inc/lib/sale_decimal.php';
require __DIR__.'/../../../inc/lib/manual_pond_soil.php';
function update_mc($rating) { if (($GLOBALS['mode'] ?? '')==='fail_collective') throw new RuntimeException('Тестовый отказ опыта колхоза'); }
db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
$mode=$argv[1]; $single=($argv[2] ?? '')==='single'; $time=2000000000;
$table='kolhoz_ground_f'; $suffix=''; $skill='soiler_f'; $last='last_soil_f';
db_query("CREATE TEMPORARY TABLE kolhoz_user (id INT PRIMARY KEY, money DECIMAL(65,6), rating DECIMAL(65,6), level INT, `$skill` INT, `$last` INT, agronom INT) ENGINE=InnoDB");
db_query("CREATE TEMPORARY TABLE `$table` (id INT PRIMARY KEY, id_user INT, `id_plant$suffix` INT, `soil$suffix` INT, time BIGINT, `time_soil$suffix` BIGINT) ENGINE=InnoDB");
db_query("CREATE TEMPORARY TABLE `kolhoz_korm` (id INT PRIMARY KEY, cena DECIMAL(65,0), rating INT, time INT, level INT) ENGINE=InnoDB");
db_query("CREATE TEMPORARY TABLE `kolhoz_fish` (id INT PRIMARY KEY) ENGINE=InnoDB");
db_query("INSERT INTO kolhoz_user VALUES (3,200,1000,30,1,1,20)");
db_query("INSERT INTO `kolhoz_korm` VALUES (1,10,2,600,1)");
db_query("INSERT INTO `kolhoz_fish` VALUES (5)");
// Только1/2 готовы: пустое, зрелое, уже удобренное, ожидающее и чужое исключаются.
db_query("INSERT INTO `$table` VALUES (1,3,5,0,2000010000,0),(2,3,5,0,2000010000,0),(3,3,0,0,2000010000,0),(4,3,5,0,2000000000,0),(5,3,5,1,2000010000,0),(6,3,5,0,2000010000,2000000001),(7,4,5,0,2000010000,0)");
if ($mode==='large') {
    db_query("UPDATE `kolhoz_korm` SET cena='9223372036854775808'");
    db_query("UPDATE kolhoz_user SET money='20000000000000000000'");
}
if ($mode==='overflow') db_query("UPDATE `kolhoz_korm` SET cena='".str_repeat('9',59)."'");
if ($mode==='zero') db_query("UPDATE `kolhoz_korm` SET cena=0");
if ($mode==='negative') db_query("UPDATE `kolhoz_korm` SET cena=-10");
if ($mode==='low') db_query('UPDATE kolhoz_user SET money=15');
if ($mode==='fraction') db_query('UPDATE kolhoz_user SET money=19.125');
$soil=db_row("SELECT * FROM `kolhoz_korm` WHERE id=1");
if ($mode==='price') db_query("UPDATE `kolhoz_korm` SET cena=25");
if ($mode==='price_low') {
    db_query("UPDATE `kolhoz_korm` SET cena=25");
    db_query('UPDATE kolhoz_user SET money=30');
}
if ($mode==='catalog_level') db_query("UPDATE `kolhoz_korm` SET level=31");
if ($mode==='access') db_query('UPDATE kolhoz_user SET level=29');
if ($mode==='level') db_query('UPDATE kolhoz_user SET level=0');
if ($mode==='skill') db_query("UPDATE kolhoz_user SET `$skill`=0");
if ($mode==='skill_changed') db_query("UPDATE kolhoz_user SET `$skill`=2");
if ($mode==='last') db_query("UPDATE kolhoz_user SET `$last`=2");
if ($mode==='rating' || $mode==='duration') db_query("UPDATE `kolhoz_korm` SET ".($mode==='rating'?'rating=3':'time=601'));
if ($mode==='missing') db_query("DELETE FROM `kolhoz_korm`");
if ($mode==='fail_ground') db_query("ALTER TABLE `$table` ADD CONSTRAINT soil_limit CHECK (id<>2 OR `soil$suffix`=0)");
if ($mode==='fail_rating') db_query('ALTER TABLE kolhoz_user ADD CONSTRAINT rating_limit CHECK (rating=1000)');
if ($mode==='fail_selection') { db_query('UPDATE kolhoz_user SET last_soil_f=2'); db_query('ALTER TABLE kolhoz_user ADD CONSTRAINT selection_limit CHECK (last_soil_f=2)'); }
$before=db_all("SELECT * FROM `$table` ORDER BY id"); $error=false;
try {
    $result=manual_pond_soil(3,$single?($mode==='foreign'?7:1):null,$time,$soil,2,600,1);
    if ($mode==='repeat') $result=manual_pond_soil(3,$single?($mode==='foreign'?7:1):null,$time,$soil,2,600,1);
} catch (RuntimeException | InvalidArgumentException $e) { $result=[false,'0',0,'0']; $error=true; }
$canonical=static function ($value): string { $parts=explode('.',(string)$value,2); $fraction=rtrim($parts[1] ?? '','0'); return $parts[0].($fraction===''?'':'.'.$fraction); };
$unchanged=true;
foreach (db_all("SELECT * FROM `$table` ORDER BY id") as $i=>$row) if ($i>=2 && $row!==$before[$i]) $unchanged=false;
echo json_encode([
    $canonical(db_val('SELECT money FROM kolhoz_user')), $canonical(db_val('SELECT rating FROM kolhoz_user')),
    (int)db_val("SELECT COUNT(*) FROM `$table` WHERE id IN (1,2) AND `soil$suffix`=1"),
    $canonical(is_bool($result[3]) ? (int)$result[3] : $result[3]), $unchanged, $error,
]);
