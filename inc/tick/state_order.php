<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/plant_availability.php';

/** Обновляет госзаказ и возвращает активный снимок для текущего запроса. */
/** @return array<array-key,mixed>|false */
function tick_state_order(int $time): array|false
{

$gos=db_fetch_array(db_query("SELECT * FROM `kolhoz_collective_gos` WHERE `active` = '1' ORDER BY `time` DESC LIMIT 1"));
if(!$gos)
{
$last_gos=db_fetch_array(db_query("SELECT * FROM `kolhoz_collective_gos` WHERE `active` = '0' ORDER BY `time` DESC LIMIT 1"));
$plant_gos=db_row('SELECT id FROM kolhoz_plant WHERE id <> ? AND '.farm_available_sql().' ORDER BY RAND() LIMIT 1', [(int)($last_gos['id_plant'] ?? 0)]);
if (!$plant_gos) return false;
$type='rating';
$rand=random_int(1,9);
if($rand==3 || $rand==6 || $rand==9)$type='harvest';
db_query("INSERT INTO `kolhoz_collective_gos` SET `time` = '".($time+((3600*24*3)+(random_int(1,9)*60)))."', `id_plant` = '$plant_gos[id]', `type` = '$type', `active` = '1'");
$gos=db_fetch_array(db_query("SELECT * FROM `kolhoz_collective_gos` WHERE `active` = '1' ORDER BY `time` DESC LIMIT 1"));
db_query("INSERT INTO `kolhoz_collective_comp` SET `time` = '$time', `id_gos` = '$gos[id]'");
$comp=db_fetch_array(db_query("SELECT * FROM `kolhoz_collective_comp` WHERE `id` = '".db_insert_id()."'"));
$q=db_query("SELECT * FROM `kolhoz_user` WHERE `goscomp` = '1' ORDER BY `goscomp_time` ASC");
$num=0;
$num2=0;
while($post=db_fetch_array($q))
{
if($post['goscomp_plant']==$gos['id_plant'])
{
$num2++;
if($num2==1)$prize=500;elseif($num2==2)$prize=250;elseif($num2==3)$prize=100;else $prize=50;
}
else
{
$prize=10;
}
$rubies=$prize;
db_tx(static function () use ($post, $comp, $rubies): bool {
    if (db_exec("UPDATE `kolhoz_user` SET `goscomp` = '0' WHERE `id` = ? AND `goscomp` = '1'", [$post['id']]) !== 1) return false;
    wallet_add((int)$post['id'], 'rubies', (int)$rubies);
    return db_exec('INSERT INTO `kolhoz_collective_comp_user` (`id_user`, `id_comp`, `count`) VALUES (?, ?, ?)', [$post['id'], $comp['id'], $rubies]) === 1;
});
}
}
else
{
if($gos['time']<=$time)
{
db_tx(static function () use ($gos): bool {
if (db_exec("UPDATE `kolhoz_collective_gos` SET `active` = '0' WHERE `id` = ? AND `active` = '1'", [$gos['id']]) !== 1) return false;
$q=db_query("SELECT * FROM `kolhoz_collective` WHERE (`rating_gos` > '10000000' OR `rating_gos` = '10000000') FOR UPDATE");
$num=0;
while($post=db_fetch_array($q))
{
$num++;
if($num==1)$prize=2000;elseif($num==2)$prize=1000;else $prize=0;
$oth=floor(($post['rating_gos']-10000000)/1000000);
$other=100+$oth;
if($other>500)$other=500;
$rubies=$prize+$other;
if (db_exec("UPDATE `kolhoz_collective` SET `rating_gos` = '0' WHERE `id` = ?", [$post['id']]) < 0) return false;
ct_wallet_add((int)$post['id'], 'rubies', (int)$rubies);
if (db_exec('INSERT INTO `kolhoz_collective_gos_ct` (`id_collective`, `id_gos`, `count`) VALUES (?, ?, ?)', [$post['id'], $gos['id'], $rubies]) !== 1) return false;
if (db_exec("UPDATE `kolhoz_collective_user` SET `rating_gos` = '0' WHERE `id_collective` = ?", [$post['id']]) < 0) return false;
}
return db_exec('DELETE FROM `kolhoz_collective_rating_gos`') >= 0;
});
}
}

return $gos;
}
