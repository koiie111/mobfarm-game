<?php 
require_admin();
require_once __DIR__.'/lib/admin_log_delta.php';
echo '<div class="event"><h1><a href="?admin_mod='.intval($_GET['admin_mod']).'">Admin Mod</a> | <a href="?admin_mod='.intval($_GET['admin_mod']).'&log='.random_int(10,90).'">Лог</a></h1></div>'."\n";
echo '<div class="content"><div class="content block">'."\n";

$na_vivod = 20; // Колличество сообщений на страницу
$k_post = db_result(db_querll('SELECT COUNT(`id`) FROM `admin_mod_log`'),0);
if($k_post==0){echo 'Список пуст...';}
$k_page=k_page($k_post,$na_vivod);
$page=page($k_page);
$start=$na_vivod*$page-$na_vivod;
$q=db_querll('SELECT * FROM `admin_mod_log` ORDER BY `id` DESC LIMIT '.$start.', '.$na_vivod.'');

while($info=db_fetch_assoc($q)){
echo '<div class="block event small" style="color:#FCEFA0;">'."\n";
echo $info['id'].') <a href="?user='.$info['id_user'].'">'.nc($info['id_user']).'</a> '.vremja($info['time']).' изменил ';
if (str_starts_with($info['type'], 'c_')) echo 'колхоз №'.(int)$info['id_komu'];
else echo '<a href="?user='.$info['id_komu'].'">'.nc($info['id_komu']).'</a>';
echo '<br/>'.hsc($info['type']).': '.hsc($info['one_value']).' → '.hsc($info['two_value']).'<br/>';

$delta=admin_log_delta((string)$info['one_value'],(string)$info['two_value']);
$units=['money_log'=>'монет','rubies_log'=>'рубинов','zkl_log'=>'ключ','euro_log'=>'евро','level_log'=>'ур','rating_log'=>'опыта','sha_number_log'=>'шахт','bel_number_log'=>'белтов'];
if (isset($units[$info['type']]) && $delta!==null) {
    try {
        $formatted=$info['type']==='rating_log' ? rating($delta) : (in_array($info['type'], ['money_log','rubies_log','zkl_log','euro_log'], true) ? razdelen($delta) : $delta);
    } catch (RuntimeException $e) {
        // В старом журнале возможна точность больше допустимой для кошелька.
        $formatted=$delta;
    }
    echo ' <span style="color:#FFFF00;">'.hsc((string)$formatted).' '.$units[$info['type']].'</span>.' . "\n";
}
elseif($info['type']=='sh_time_log'){echo ' <span style="color:#FFFF00;">Время в шахтах, было '.$info['one_value'].' стало '.$info['two_value'].'</span>'."\n";}
elseif($info['type']=='almaznaya_time_log'){echo ' <span style="color:#FFFF00;">Время в алмазной, было '.$info['one_value'].' стало '.$info['two_value'].'</span>'."\n";}

echo '</div>'."\n";
}

if($k_page>1){echo"<br/>"; str("?admin_mod&log&",$k_page,$page);}

echo '</div></div>'."\n";
include_once('inc/foot.php');
?>