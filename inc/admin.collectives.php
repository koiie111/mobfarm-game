<?php 
require_admin();
if (isset($_GET['del'], $_GET['ok'])) csrf_check();
if (isset($_GET['add'])) {
    http_response_code(404);
    echo '<div class="content">Раздел недоступен.</div>';
    return;
}

if(isset($_GET['edit']) && intval($_GET['edit'])!=NULL && ($edit=db_row("SELECT * FROM `kolhoz_collective` WHERE `id` = ?", [intval($_GET['edit'])])))
{


if(isset($_GET['change_images']))
{
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Заменить изображение</h1></div>";
echo '<div class="content"><div class="content block">';
if(isset($_POST['ok']))
{
if(isset($_FILES['inc']))
{
$type = $_FILES['inc']['type'];
if ($type!=='image/jpeg' && $type!=='image/jpg' && $type!=='image/gif' && $type!=='image/png'){$err=1;err_game('Это не картинка');}
}
else {$err=1;err_game('Выберите картинку');}
if (!isset($err))
{
$tmp = $_FILES['inc']['tmp_name'];
safe_move_uploaded_file($tmp,
"images/soils/$edit[id].png");
header("Location:?admin=$admin&edit=$edit[id]"); exit;
}
}
echo "<form method=\"post\" enctype='multipart/form-data'>".csrf_field()."\n";
echo "Изображение удобрения:<br/><input type='inc' name='inc' /><br/>\n";
echo "<input value='Сохранить' type='submit' name='ok' /></form><br />\n";
echo "</div>";
include_once 'inc/foot.php';
exit;
}
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Редактировать</h1></div>";
echo '<div class="content"><div class="content block">';


if(isset($_POST['ok']))
{
$changed=db_tx(static function () use ($edit): bool {
    $locked=db_row('SELECT * FROM `kolhoz_collective` WHERE `id` = ? FOR UPDATE', [(int)$edit['id']]);
    if (!$locked) return false;
    $resources=['money','rubies','rating'];
    $numbers=['level','tehnika','station','flowerbed','soil','irrigate','school','vet','bank','lib','greenhouse'];
    $changes=[];
    foreach (array_merge(['name'], $resources, $numbers) as $field) {
        if (!array_key_exists($field, $_POST) || !array_key_exists($field, $locked)) continue;
        $value=$_POST[$field];
        if (!is_string($value)) return false;
        if ($field === 'name') {
            if (strlen2($value)<1) return false;
            $changes[$field]=$value;
        } else {
            if (in_array($field, $resources, true)) {
                $number=admin_decimal_normalize($value);
                if ($number===null || str_contains($number, '.')) return false;
            } else {
                $number=admin_int_exact($value);
                if ($number===null) return false;
            }
            $changes[$field]=$number;
        }
    }
    foreach ($changes as $field => $value) {
        if (in_array($field, $resources, true)) {
            if (!admin_resource_change((int)$GLOBALS['ku']['id'], 'collective', (int)$locked['id'], $field, $value)) return false;
        } elseif (db_exec("UPDATE `kolhoz_collective` SET `$field` = ? WHERE `id` = ?", [$value, (int)$locked['id']]) < 0) return false;
    }
    return true;
});
if ($changed) { header("Location:?admin=$admin"); exit; }
err_game('Не удалось изменить данные колхоза.');
}
echo "<ul>";
echo "<li style='padding-bottom:8px'>";
echo "<div class='small'>";
echo "</div></ul><div style='clear:both'></div>";
echo "<form method=\"post\">".csrf_field()."\n";
echo "Название:<br /><input name=\"name\" type=\"text\" maxlength='32' value='".hsc($edit['name'])."' /><br />\n";echo "Опыт:<br /><input name=\"rating\" type=\"text\" maxlength='32' value='$edit[rating]' /><br />\n";echo "Монеты:<br /><input name=\"money\" type=\"text\" maxlength='32' value='$edit[money]' /><br />\n";echo "Рубины:<br /><input name=\"rubies\" type=\"text\" maxlength='32' value='$edit[rubies]'/><br />\n";echo "Уровень:<br /><input name=\"level\" type=\"text\" maxlength='32' value='$edit[level]' /><br />\n";echo "Механизация:<br /><input name=\"tehnika\" type=\"text\" maxlength='32' value='$edit[tehnika]' /><br />\n";echo "Заправка:<br /><input name=\"station\" type=\"text\" maxlength='32' value='$edit[station]' /><br />\n";echo "Цветник:<br /><input name=\"flowerbed\" type=\"text\" maxlength='32' value='$edit[flowerbed]' /><br />\n";echo "Склад удобрений:<br /><input name=\"soil\" type=\"text\" maxlength='32' value='$edit[soil]' /><br />\n";echo "Оросительная система:<br /><input name=\"irrigate\" type=\"text\" maxlength='32' value='$edit[irrigate]' /><br />\n";echo "Школа:<br /><input name=\"school\" type=\"text\" maxlength='32' value='$edit[school]' /><br />\n";echo "Ветеринарная клиника:<br /><input name=\"vet\" type=\"text\" maxlength='32' value='$edit[vet]' /><br />\n";echo "Банк:<br /><input name=\"bank\" type=\"text\" maxlength='32' value='$edit[bank]' /><br />\n";echo "Библиотека:<br /><input name=\"lib\" type=\"text\" maxlength='32' value='$edit[lib]' /><br />\n";echo "Теплица:<br /><input name=\"greenhouse\" type=\"text\" maxlength='32' value='$edit[greenhouse]' /><br />\n";echo "<input value='Сохранить' type='submit' name='ok' /></form>\n";
echo "</div>";
include_once 'inc/foot.php';
exit;
}



if(isset($_GET['del']) && intval($_GET['del'])!=NULL && ($del=db_row("SELECT * FROM `kolhoz_collective` WHERE `id` = ?", [intval($_GET['del'])])))
{
if(isset($_GET['ok']))
{
db_querll("DELETE FROM `kolhoz_collective` WHERE `id` = '$del[id]'");
header("Location:?admin=$admin"); exit;
}
podtv("?admin=$admin&del=$del[id]&ok".csrf_q(),"?admin=$admin");
include_once 'inc/foot.php';
}

echo "<div class='event'><h1><a href='?admin=list'>Админка</a> / $admin_name</h1></div>";
echo '<div class="content"><div class="content block">';


$k_post = db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective`"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_querll("SELECT * FROM `kolhoz_collective` ORDER BY `id` DESC LIMIT $start, $set[p_str]");
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<a href='?admin=$admin&edit=$post[id]'><img width='16' height='16' src='images/icons/guild.png' alt='o' class='portrait'></a><div><span><a href= '?admin=$admin&edit=$post[id]'>".hsc($post['name'])."</a></span><span class='minor'></span></span></div><div style='clear:both'></div></li>";
}
if ($k_page>1)str("?admin=$admin&",$k_page,$page); // Вывод страниц
echo "</ul></div>";
include_once 'inc/foot.php';
?>