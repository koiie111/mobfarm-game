<?php 
require_admin();
if($ku['status']==3){
if($_SERVER['REQUEST_METHOD']==='POST')check_same_origin();

if(isset($_GET['log'])){
include_once('inc/admin_mod_log.php');
exit;
}

echo '<div class="event"><h1>Admin Mod | <a href="?admin_mod='.intval($_GET['admin_mod']).'&log">Лог</a></h1></div>'."\n";
echo '<div class="content"><div class="content block">'."\n";

$user_admin_mod = db_fetch_array(db_querll("SELECT `id`,`nick`,`money`,`rating`,`rubies`,`euro`,`level`,`plat_rol_time` FROM `kolhoz_user` WHERE `id`=?", [intval($_GET['admin_mod'])]));

echo '<form action="?admin_mod">'."\n";
echo 'Пользователь ID:<input type="text" size="6" name="admin_mod" value="'.intval($_GET['admin_mod']).'"/> <input type="submit" value="OK"/>'."\n";
echo '</form>'."\n";

echo '</div></div>'."\n";
echo '<div class="content"><div class="content block">'."\n";

if(($_GET['admin_mod']!='') && $user_admin_mod){
//==========================================================//
if(isset($_POST['money_submit']) && $_POST['money_submit']!=''){
$value=$_POST['money_number'] ?? null;
$a=is_string($value) ? admin_decimal_normalize($value) : null;
if ($a!==null && !str_contains($a, '.')) {
if (str_starts_with($a, '-')) $a='0';
if (admin_resource_change((int)$ku['id'], 'user', (int)$user_admin_mod['id'], 'money', $a)) {
header('location:?admin_mod='.(int)$_GET['admin_mod']); exit;
}
}
err_game('Не удалось изменить значение.');
}
echo '<form method="post" action="?admin_mod='.intval($_GET['admin_mod']).'">'.csrf_field().''."\n";
echo 'Монеты: <input type="text" size="25" name="money_number" value="'.hsc(wallet_decimal_string((string)$user_admin_mod['money'])).'"/> <input type="submit" name="money_submit" value="OK"/>'."\n";
echo '</form>'."\n";
//==========================================================//
if(isset($_POST['rubies_submit']) && $_POST['rubies_submit']!=''){
$value=$_POST['rubies_number'] ?? null;
$a=is_string($value) ? admin_decimal_normalize($value) : null;
if ($a!==null && !str_contains($a, '.')) {
if (str_starts_with($a, '-')) $a='0';
if (admin_resource_change((int)$ku['id'], 'user', (int)$user_admin_mod['id'], 'rubies', $a)) {
header('location:?admin_mod='.(int)$_GET['admin_mod']); exit;
}
}
err_game('Не удалось изменить значение.');
}
echo '<form method="post" action="?admin_mod='.intval($_GET['admin_mod']).'">'.csrf_field().''."\n";
echo 'Рубины: <input type="text" size="25" name="rubies_number" value="'.hsc(wallet_decimal_string((string)$user_admin_mod['rubies'])).'"/> <input type="submit" name="rubies_submit" value="OK"/>'."\n";
echo '</form>'."\n";
//==========================================================//
if(isset($_POST['euro_submit']) && $_POST['euro_submit']!=''){
$value=$_POST['euro_number'] ?? null;
$a=is_string($value) ? admin_decimal_normalize($value) : null;
if ($a!==null && !str_contains($a, '.')) {
if (str_starts_with($a, '-')) $a='0';
if (admin_resource_change((int)$ku['id'], 'user', (int)$user_admin_mod['id'], 'euro', $a)) {
header('location:?admin_mod='.(int)$_GET['admin_mod']); exit;
}
}
err_game('Не удалось изменить значение.');
}
echo '<form method="post" action="?admin_mod='.intval($_GET['admin_mod']).'">'.csrf_field().''."\n";
echo 'Евро: <input type="text" size="25" name="euro_number" value="'.hsc(wallet_decimal_string((string)$user_admin_mod['euro'])).'"/> <input type="submit" name="euro_submit" value="OK"/>'."\n";
echo '</form>'."\n";
//==========================================================//
if(isset($_POST['level_submit']) && $_POST['level_submit']!=''){
$value=$_POST['level_number'] ?? null;
$a=is_string($value) ? admin_int_exact($value) : null;
if ($a!==null) {
if($a < 0)$a=1;
$levels=db_run('SELECT `id`, `level`, `rating` FROM `kolhoz_level` ORDER BY `id`');
$lastId=null;
$valid=$levels instanceof mysqli_result;
if ($valid) {
    while ($entry=mysqli_fetch_assoc($levels)) {
        $rating=admin_decimal_normalize((string)$entry['rating']);
        if ($rating===null || str_contains($rating, '.')) { $valid=false; break; }
        if ($entry['level']==$a) { $lastId=$entry['id']; break; }
    }
    mysqli_free_result($levels);
}
$ee_ww=!$valid ? null : ($lastId===null
    ? db_val("SELECT CAST(1 + COALESCE(SUM(CAST(`rating` AS DECIMAL(65,0)) + CASE WHEN `level` > 70 THEN 5000 ELSE 0 END),0) AS CHAR) FROM `kolhoz_level`")
    : db_val("SELECT CAST(1 + COALESCE(SUM(CAST(`rating` AS DECIMAL(65,0)) + CASE WHEN `level` > 70 THEN 5000 ELSE 0 END),0) AS CHAR) FROM `kolhoz_level` WHERE `id` <= ?", [$lastId]));
if (mysqli_warning_count($GLOBALS['db'])>0) $ee_ww=null;
if ($ee_ww===null) { err_game('Не удалось рассчитать опыт.'); }
else {
$changed=db_tx(static function () use ($ku, $user_admin_mod, $a, $ee_ww): bool {
    if (!admin_resource_change((int)$ku['id'], 'user', (int)$user_admin_mod['id'], 'level', $a)) return false;
    return admin_resource_change((int)$ku['id'], 'user', (int)$user_admin_mod['id'], 'rating', (string)$ee_ww);
});
if ($changed) { header('location:?admin_mod='.(int)$_GET['admin_mod']); exit; }
}
}
err_game('Не удалось изменить уровень.');
}
echo '<form method="post" action="?admin_mod='.intval($_GET['admin_mod']).'">'.csrf_field().''."\n";
echo 'Уровень: <input type="text" size="25" name="level_number" value="'.hsc(wallet_decimal_string((string)$user_admin_mod['level'])).'"/> <input type="submit" name="level_submit" value="OK"/>'."\n";
echo '</form>'."\n";
//==========================================================//
if(isset($_POST['rating_submit']) && $_POST['rating_submit']!=''){
$value=$_POST['rating_number'] ?? null;
$a=is_string($value) ? admin_decimal_normalize($value) : null;
if ($a!==null && !str_contains($a, '.')) {
if (str_starts_with($a, '-')) $a='0';
if (admin_resource_change((int)$ku['id'], 'user', (int)$user_admin_mod['id'], 'rating', $a)) {
header('location:?admin_mod='.(int)$_GET['admin_mod']); exit;
}
}
err_game('Не удалось изменить значение.');
}
echo '<form method="post" action="?admin_mod='.intval($_GET['admin_mod']).'">'.csrf_field().''."\n";
echo 'Опыт: <input type="text" size="25" name="rating_number" value="'.hsc(wallet_decimal_string((string)$user_admin_mod['rating'])).'"/> <input type="submit" name="rating_submit" value="OK"/>'."\n";
echo '</form>'."\n";
//==========================================================//



//==========================================================//
echo '<hr size="1" color="#114411"/>'."\n";

if(isset($_POST['plat_rol_time_sumit'], $_POST['stata'], $_POST['plat_rol_time_days'], $_POST['plat_rol_time_watch']) && $_POST['plat_rol_time_sumit']!='' && in_array((string)$_POST['stata'], ['1','2'], true) && is_numeric($_POST['plat_rol_time_days']) && is_numeric($_POST['plat_rol_time_watch'])){
$a = floor($_POST['plat_rol_time_days']);
$b = floor($_POST['plat_rol_time_watch']);
if(($a < 0)||($a == '')){$a = 0;}
if(($b < 0)||($b == '')){$b = 0;}
if($_POST['stata']==1){$cc = 'blatnoy';}
elseif($_POST['stata']==2){$cc = '';}
$dd_d = (($a*24)*60)*60;
$hh_h = ($b*60)*60;
db_querll('UPDATE `kolhoz_user` SET `plat_rol`="'.$cc.'", `plat_rol_time`="'.(($dd_d+$hh_h)+time()).'" WHERE id="'.$user_admin_mod['id'].'"');
header('location:?admin_mod='.$_GET['admin_mod']); exit;
}
echo '<form method="post" action="?admin_mod='.intval($_GET['admin_mod']).'">'.csrf_field().''."\n";
if($user_admin_mod['plat_rol_time']>time()){
echo 'Платный статус: <span class="title">'.plat_rol_name($user_admin_mod['id']).'</span> на <span class="title">'."\n";
echo time_left($user_admin_mod['plat_rol_time']-time());
echo '</span><br/>'."\n";
} else {echo '<span class="title">Нет платного статуса!</span><br/>'."\n";}
echo '<label>[Блатной <input type="radio" name="stata" value="1"/>]</label> <label>[Нет статуса <input type="radio" name="stata" value="2"/>]</label><!-- <label>[Нет <input type="radio" name="stata" value="3"/>]</label>--><br/>'."\n";
echo 'Дни:<input type="text" size="6" name="plat_rol_time_days"/> Часы:<input type="text" size="5" name="plat_rol_time_watch"/><br/>'."\n";
echo '<input type="submit" name="plat_rol_time_sumit" value="Установить время"/>'."\n";
echo '</form>'."\n";
//==========================================================//
} else {echo 'Введите целочисленный ID пользователя в поле выше!';}

echo '</div></div>'."\n";
include_once('inc/foot.php');
} else {header('location:?myfarm'); exit;}
?>