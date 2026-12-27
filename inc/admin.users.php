<?php 
require_admin();
if (isset($_GET['del'], $_GET['ok'])) csrf_check();
if(isset($_GET['edit']) && intval($_GET['edit'])!=NULL && ($edit=db_row("SELECT * FROM `kolhoz_user` WHERE `id` = ?", [intval($_GET['edit'])])))
{
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Редактировать</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_POST['ok']))
{
$result=db_tx(static function () use ($edit): array|bool {
    $locked=db_row('SELECT * FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [(int)$edit['id']]);
    if (!$locked) return false;
    $resources=['money','rubies','level','rating','karta','labs','crystal','klyuch_1','sunduk_1'];
    $numbers=['time','vetryak','vetryak_time','status','arena_win','lab_time','tehnika'];
    $strings=['cook_mas','email','brak'];
    $changes=[];
    foreach (array_merge($resources, $numbers, $strings) as $field) {
        if (!array_key_exists($field, $_POST) || !array_key_exists($field, $locked)) continue;
        $value=$_POST[$field];
        if (!is_string($value)) return false;
        if (in_array($field, $strings, true)) $changes[$field]=$value;
        elseif (in_array($field, $resources, true)) {
            $number=admin_decimal_normalize($value);
            if ($number===null || str_contains($number, '.')) return false;
            $changes[$field]=$number;
        } else {
            $number=admin_int_exact($value);
            if ($number===null) return false;
            if (in_array($field, ['time','vetryak_time'], true) && ($number > intdiv(PHP_INT_MAX-time(), 60) || $number < intdiv(PHP_INT_MIN, 60))) return false;
            $changes[$field]=$number;
        }
    }
    foreach ($changes as $field => $value) {
        if (in_array($field, $resources, true)) {
            if (!admin_resource_change((int)$GLOBALS['ku']['id'], 'user', (int)$locked['id'], $field, $value)) return false;
        } else {
            if ($field === 'time') $value *= 60;
            if ($field === 'vetryak_time') $value = time()+$value*60;
            if (db_exec("UPDATE `kolhoz_user` SET `$field` = ? WHERE `id` = ?", [$value, (int)$locked['id']]) < 0) return false;
        }
    }
    return ['status_changed' => isset($changes['status']) && $changes['status'] !== (int)$locked['status']];
});
if ($result !== false) {
    if ($result['status_changed']) session_regenerate_id(true);
    header("Location:?admin=$admin&edit=$edit[id]");
    exit;
}
err_game('Не удалось изменить данные игрока.');
}
echo "<ul>";
echo "<li style='padding-bottom:8px'>";
echo "<div class='small'>";
echo "</div></ul><div style='clear:both'></div>";



echo "<form method=\"post\" />".csrf_field()."\n";      

echo "Игровой ник:<br /><input name=\"nick\" type=\"text\" maxlength='32' value='".hsc($edit['nick'])."' disabled='disabled' /><br />\n";

echo "Монеты:<br /><input type='text' name='money' value='$edit[money]' /><br/>\n"; 

echo "Рубины:<br /><input type='text' name='rubies' value='$edit[rubies]' /><br />\n";  

echo "Уровень:<br /><input type='text' name='level' value='$edit[level]'/><br />\n"; 

echo "Опыт:<br /><input type='text' name='rating' value='$edit[rating]' /><br />\n"; 

if($ku['id']=='1'){ echo "EMAIL:<br /><input name=\"email\" type=\"text\" maxlength='32' value='$edit[email]'/><br />\n";}
if($ku['id']=='1'){ echo "Статус 0,1,2,3:<br /><input name=\"status\" type=\"text\" maxlength='32' value='$edit[status]'/><br />\n";}
if($ku['id']=='1'){ echo "Reit arena_win:<br /><input name=\"arena_win\" type=\"text\" maxlength='32' value='$edit[arena_win]'/><br />\n";}

if($ku['id']=='1' && array_key_exists('lab_time', $edit)){ echo "lab_time:<br /><input name=\"lab_time\" type=\"text\" maxlength='32' value='$edit[lab_time]'/><br />\n";}
if($ku['id']=='1' && array_key_exists('labs', $edit)){ echo "labs:<br /><input name=\"labs\" type=\"text\" maxlength='12' value='$edit[labs]'/><br />\n";}
if($ku['id']=='1' && array_key_exists('crystal', $edit)){ echo "Кристаллы:<br /><input name=\"crystal\" type=\"text\" maxlength='12' value='$edit[crystal]'/><br />\n";}
echo "Игровое время (min):<br /><input name=\"time\" type=\"text\" maxlength='32' value='".(intval($edit['time']/60))."'  /><br />\n";

echo "Замужем или женат за:<br /><input name=\"brak\" type=\"text\" maxlength='32' value='$edit[brak]' /><br />\n";

if(array_key_exists('karta', $edit)) echo "Карт для шахт:<br /><input name=\"karta\" type=\"text\" maxlength='32' value='$edit[karta]' /><br />\n";
if(array_key_exists('vetryak_time', $edit)) echo "Время ветряка (в минутах):<br /><input name=\"vetryak_time\" type=\"text\" maxlength='32' value='".(intval(($edit['vetryak_time']-time())/60))."' /><br />\n";
echo "Кулинарное мастерство:<br /><input name=\"cook_mas\" type=\"text\" maxlength='32' value='$edit[cook_mas]' /><br />\n";

echo "Достижения:<br /><input name=\"dostig\" type=\"text\" maxlength='32' value='$edit[dostig]'  disabled='disabled' /><br />\n";

if(array_key_exists('klyuch_1', $edit)) echo "Ключей:<br /><input name=\"klyuch_1\" type=\"text\" maxlength='32' value='$edit[klyuch_1]' /><br />\n";
if(array_key_exists('sunduk_1', $edit)) echo "Сундуков:<br /><input name=\"sunduk_1\" type=\"text\" maxlength='32' value='$edit[sunduk_1]' /><br />\n";

echo "Конвейер:<br /><input name=\"conveyor\" type=\"text\" maxlength='32' value='$edit[conveyor]' disabled='disabled'/><br />\n";

if(array_key_exists('autocrane', $edit)) echo "Автопогрузчик:<br /><input name=\"autocrane\" type=\"text\" maxlength='32' value='$edit[autocrane]'  disabled='disabled' /><br />\n";
if(array_key_exists('incubator', $edit)) echo "Инкубатор:<br /><input name=\"incubator\" type=\"text\" maxlength='32' value='$edit[incubator]'  disabled='disabled' /><br />\n";

echo "Культиватор:<br /><input name=\"cultivator\" type=\"text\" maxlength='32' value='$edit[cultivator]'  disabled='disabled' /><br />\n";

echo "Кормушка:<br /><input name=\"fooder\" type=\"text\" maxlength='32' value='$edit[fooder]'  disabled='disabled' /><br />\n";

if(array_key_exists('fishfooder', $edit)) echo "Автокормушка:<br /><input name=\"fishfooder\" type=\"text\" maxlength='32' value='$edit[fishfooder]'  disabled='disabled' /><br />\n";

echo "Клумба:<br /><input name=\"flowerbed\" type=\"text\" maxlength='32' value='$edit[flowerbed]'  disabled='disabled' /><br />\n";

echo "Комбайн:<br /><input name=\"harvester\" type=\"text\" maxlength='32' value='$edit[harvester]'  disabled='disabled' /><br />\n";

echo "Ороситель:<br /><input name=\"irregate\" type=\"text\" maxlength='32' value='$edit[irregate]'  disabled='disabled' /><br />\n";

echo "Сеялка:<br /><input name=\"seeder\" type=\"text\" maxlength='32' value='$edit[seeder]'  disabled='disabled' /><br />\n";

echo "Удобритель:<br /><input name=\"soiler\" type=\"text\" maxlength='32' value='$edit[soiler]' disabled='disabled'/><br />\n"; 

echo "Двойной опыт:<br /><input name=\"expdouble\" type=\"text\" maxlength='32' value='$edit[expdouble]' disabled='disabled' /><br />\n";
echo "<input value='Сохранить' type='submit' name='ok' /></form>\n";     

echo "<div class='block'><br/>@ <a href='?admin=$admin&del=$edit[id]'>Удалить игрока</a></div>";       



echo "</div>";
include_once 'inc/foot.php';
exit;}





if(isset($_GET['del']) && intval($_GET['del'])!=NULL && ($del=db_row("SELECT `id` FROM `kolhoz_user` WHERE `id` = ?", [intval($_GET['del'])])))
{
if(isset($_GET['ok']))         
{
 if($ku['status']==3 && $del['id']!=1 && $del['id']!=2) {   
 db_query("DELETE FROM `kolhoz_user` WHERE `id` = '$del[id]'"); 
header("Location:?admin=$admin");
}else{ echo err_game("sorry,error"); include_once'inc/foot.php'; exit; }  
}


podtv("?admin=$admin&del=$del[id]&ok".csrf_q(),"?admin=$admin");
include_once 'inc/foot.php';
}

echo "<div class='event'><h1><a href='?admin=list'>Админка</a> / $admin_name</h1></div>";
echo '<div class="content"><div class="block">';


$k_post = db_result(db_query("SELECT COUNT(*) FROM `kolhoz_user`"),0);
if ($k_post==0)
{
echo "Список пользователей пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_query("SELECT * FROM `kolhoz_user` ORDER BY `id` DESC LIMIT $start, $set[p_str]");
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<a href='?admin=$admin&edit=$post[id]'><img width='17' height='17' src='images/icons/profile.png' alt='o' class='portrait'></a><div><span><a href= '?admin=$admin&edit=$post[id]'>".hsc($post['nick'])." id: ".hsc($post['id'])."</a></span><span class='minor'>, </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[money]</span>, <img width='16' height='16' src='images/icons/ruby.png' alt='o'><span class='title'>$post[rubies]</span></span></div><div style='clear:both'></div></li>";
}
if(isset($_GET['oks']) && (isset($_POST['id']) or isset($_POST['nick']))){
$nick=(string)$_POST['nick'];
$id=(string)$_POST['id'];
if(($sank=db_row("SELECT `id` FROM `kolhoz_user` WHERE `nick` = ? or `id` = ?", [$nick, $id])))
{
header("Location:?admin=users&edit=$sank[id]"); exit;
} else echo err_game("Игрок не найден"); } 
echo "<form method=\"post\" action=\"?admin=users&oks\" />".csrf_field()."\n";
echo "Введите id игрока:<br /><input name=\"id\" type=\"text\" maxlength='32' value='' /><br />\n"; 
echo "или Ник<br /><input name=\"nick\" type=\"text\" maxlength='32' value='' /><br />\n";
echo "<input value='Найти' type='submit' name=\"oks\" /></form>\n";
if ($k_page>1)str("?admin=$admin&",$k_page,$page); // Вывод страниц
echo "</ul></div>";
include_once 'inc/foot.php';
?>
