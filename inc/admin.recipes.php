<?php
require_once __DIR__ . '/lib/catalog.php';
require_admin();
if (isset($_GET['del'], $_GET['ok'])) csrf_check();
if(isset($_GET['add']))
{
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Добавить</h1></div>";
echo '<div class="content"><div class="content block">';
if(isset($_POST['ok']) && !isset($_POST['cena'], $_POST['count'], $_POST['level'], $_POST['name'], $_POST['rating'], $_POST['ruby'], $_POST['time']))
{
err_game('Заполните все обязательные поля.');
}
elseif(isset($_POST['ok']))
{
if(isset($_FILES['inc']))
{
$type = $_FILES['inc']['type'];
if ($type!=='image/jpeg' && $type!=='image/jpg' && $type!=='image/gif' && $type!=='image/png'){$err=1;err_game('Это не картинка');}
}
else {$err=1;err_game('Выберите картинку');}
$name=(string)$_POST['name'];
if(strlen2($name)<1){$err=1;err_game('Слишком короткое название рецепта');}
$cena=intval($_POST['cena']);
$count=intval($_POST['count']);
$timee=intval($_POST['time']);
$rating=intval($_POST['rating']);
$rubies=intval($_POST['ruby']);
$level=intval($_POST['level']);
if(!is_numeric($level) || strlen2($level)<1){$err=1;err_game('Неверный уровень доступности');}
if(!is_numeric($rubies) || strlen2($rubies)<1){$err=1;err_game('Неверное к-тво рубинов за банку');}
if(!is_numeric($cena) || strlen2($cena)<1){$err=1;err_game('Неверная цена');}
if(!is_numeric($count) || strlen2($count)<1){$err=1;err_game('Неверное к-тво банок');}
if(!is_numeric($timee) || strlen2($timee)<1){$err=1;err_game('Неверное время готовки');}
if(!is_numeric($rating) || strlen2($rating)<1){$err=1;err_game('Неверный опыт');}
$timee=60*$timee;
if (!isset($err))
{
$tmp = $_FILES['inc']['tmp_name'];
$id=0;
if (!catalog_write('plant2', static function () use ($name,$cena,$count,$timee,$rating,$rubies,$level,&$id): bool {
    if (db_query("INSERT INTO `kolhoz_plant2` SET `name` = ?, `cena` = ?, `count` = ?, `time` = ?, `rating` = ?, `rubies` = ?, `level` = ?", [$name, $cena, $count, $timee, $rating, $rubies, $level])===false) return false;
    $id=db_insert_id();
    return true;
})) throw new RuntimeException('Catalog write failed.');
safe_move_uploaded_file($tmp,
"images/recipes/$id.png");
header("location: ?admin= $admin"); exit;
}
}
echo "<form method=\"post\" enctype='multipart/form-data'>".csrf_field()."\n";
echo "Название рецепта:<br /><input name=\"name\" type=\"text\" maxlength='32' value='' /><br />\n";echo "Цена:<br /><input name=\"cena\" type=\"text\" maxlength='32' value='0' /><br />\n";echo "К-тво банок:<br /><input name=\"count\" type=\"text\" maxlength='32' value=''/><br />\n";echo "Опыт:<br /><input name=\"rating\" type=\"text\" maxlength='32' value=''/><br />\n";echo "К-тво рубинов за банку:<br /><input name=\"ruby\" type=\"text\" maxlength='32' value=''/><br />\n";echo "Время готовки (минут):<br /><input name=\"time\" type=\"text\" maxlength='32' value=''/><br />\n";echo "Уровень доступности:<br /><input name=\"level\" type=\"text\" maxlength='32' value=''/><br />\n";echo "Изображение рецепта (потом можно изменить):<br/><input type='file' name='inc' /><br/>\n";
echo "<input value='Добавить' type='submit' name='ok' /><br />\n";
echo "</form>\n";
echo "</div>";
include_once 'inc/foot.php';
exit;
}





if(isset($_GET['edit']) && intval($_GET['edit'])!=NULL && ($edit=db_row("SELECT * FROM `kolhoz_plant2` WHERE `id` = ?", [intval($_GET['edit'])])))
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
"images/recipes/$edit[id].png");
header("Location:?admin=$admin&edit=$edit[id]"); exit;
}
}
echo "<form method=\"post\" enctype='multipart/form-data'>".csrf_field()."\n";
echo "Изображение закатки:<br/><input type='file' name='inc' /><br/>\n";
echo "<input value='Сохранить' type='submit' name='ok' /></form><br />\n";
echo "</div>";
include_once 'inc/foot.php';
exit;
}

echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Редактировать</h1></div>";
echo '<div class="content"><div class="content block">';

if(isset($_POST['ok']) && !isset($_POST['cena'], $_POST['count'], $_POST['level'], $_POST['name'], $_POST['rating'], $_POST['ruby'], $_POST['time']))
{
err_game('Заполните все обязательные поля.');
}
elseif(isset($_POST['ok']))
{
$name=(string)$_POST['name'];
if(strlen2($name)<1){$err=1;err_game('Слишком короткое название рецепта');}
$cena=intval($_POST['cena']);
$count=intval($_POST['count']);
$timee=intval($_POST['time']);
$rating=intval($_POST['rating']);
$rubies=intval($_POST['ruby']);
$level=intval($_POST['level']);
if(!is_numeric($level) || strlen2($level)<1){$err=1;err_game('Неверный уровень доступности');}
if(!is_numeric($rubies) || strlen2($rubies)<1){$err=1;err_game('Неверное к-тво рубинов за банку');}
if(!is_numeric($cena) || strlen2($cena)<1){$err=1;err_game('Неверная цена');}
if(!is_numeric($count) || strlen2($count)<1){$err=1;err_game('Неверное к-тво банок');}
if(!is_numeric($timee) || strlen2($timee)<1){$err=1;err_game('Неверное время готовки');}
if(!is_numeric($rating) || strlen2($rating)<1){$err=1;err_game('Неверный опыт');}
$timee=60*$timee;
if (!isset($err))
{
if (!catalog_write('plant2', static fn(): bool => db_query("UPDATE `kolhoz_plant2` SET `name` = ?, `cena` = ?, `count` = ?, `time` = ?, `rating` = ?, `rubies` = ?, `level` = ? WHERE `id` = ?", [$name, $cena, $count, $timee, $rating, $rubies, $level, (int)$edit['id']])!==false)) throw new RuntimeException('Catalog write failed.');
header("Location:?admin=$admin"); exit;
}
}
echo "<ul>";
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='".hsc(catalog_image('recipes', $edit['id']))."' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "<a href='?admin=$admin&edit=$edit[id]&change_images'>Заменить изображение</a>";
echo "</div></li></ul><div style='clear:both'></div>";
echo "<form method=\"post\" enctype='multipart/form-data'>".csrf_field()."\n";
echo "Название рецепта:<br /><input name=\"name\" type=\"text\" maxlength='32' value='".hsc($edit['name'])."' /><br />\n";echo "Цена:<br /><input name=\"cena\" type=\"text\" maxlength='32' value='$edit[cena]' /><br />\n";echo "К-тво банок:<br /><input name=\"count\" type=\"text\" maxlength='32' value='$edit[count]'/><br />\n";echo "Опыт:<br /><input name=\"rating\" type=\"text\" maxlength='32' value='$edit[rating]'/><br />\n";echo "К-тво рубинов за банку:<br /><input name=\"ruby\" type=\"text\" maxlength='32' value='$edit[rubies]'/><br />\n";echo "Время готовки (минут):<br /><input name=\"time\" type=\"text\" maxlength='32' value='".($edit['time']/60)."'/><br />\n";echo "Уровень доступности:<br /><input name=\"level\" type=\"text\" maxlength='32' value='$edit[level]'/><br />\n";echo "<input value='Сохранить' type='submit' name='ok' /></form>\n";
echo "<div><br/>&raquo; <a href='?admin=$admin&del=$edit[id]'>Удалить</a></div>";
echo "</div>";
include_once 'inc/foot.php';
exit;
}



if(isset($_GET['del']) && intval($_GET['del'])!=NULL && ($del=db_row("SELECT * FROM `kolhoz_plant2` WHERE `id` = ?", [intval($_GET['del'])])))
{
if(isset($_GET['ok']))
{
if (!catalog_write('plant2', static fn(): bool => db_query('DELETE FROM `kolhoz_plant2` WHERE `id` = ?', [(int)$del['id']])!==false)) throw new RuntimeException('Catalog write failed.');
db_query("UPDATE `kolhoz_polka2` SET `id_plant` = '0' WHERE `id_plant` = '$del[id]'");
$recipeImage=catalog_image('recipes',$del['id']);
if ($recipeImage!=='images/noimage.svg' && !unlink($recipeImage)) throw new RuntimeException('Не удалось удалить изображение рецепта');
header("Location:?admin=$admin"); exit;
}
podtv("?admin=$admin&del=$del[id]&ok".csrf_q(),"?admin=$admin");
include_once 'inc/foot.php';
exit;
}

echo "<div class='event'><h1><a href='?admin=list'>Админка</a> / $admin_name</h1></div>";
echo '<div class="content"><div class="content block">';


$k_post = db_result(db_query("SELECT COUNT(*) FROM `kolhoz_plant2`"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_query("SELECT * FROM `kolhoz_plant2` ORDER BY `id` DESC LIMIT $start, $set[p_str]");
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<a href='?admin=$admin&edit=$post[id]&change_images'><img width='48' height='48' src='".hsc(catalog_image('recipes', $post['id']))."' alt='o' class='portrait'></a>";
echo "<div class='small'>";
echo "<span><a href='?admin=$admin&edit=$post[id]'>".hsc($post['name'])."</a></span> <span class='minor'>, цена: </span><span><img width='16' height='16' src='images/icons/ruby.png' alt='o'><span class='title'>$post[cena]</span></span> (доступно с $post[level] уровня</span>)</div><div class='small minor'> Время готовки: <span class='title'>".time_left($post['time'])."</span><br>Доход: <img width='16' height='16' src='images/icons/ruby.png' alt='o'><span>$post[rubies]</span>,
Опыт: <img width='16' height='16' src='images/icons/experience.png' alt='o'> <span>$post[rating]</span>,
Кол-во банок: <span>$post[count]</span> <span>шт.</span></div></li>";
}
echo "</ul>";
if ($k_page>1)str("?admin=$admin&",$k_page,$page); // Вывод страниц
echo "<div>&raquo; <a href='?admin=$admin&add'>Добавить рецепт</a></div>";
echo "</div>";
include_once 'inc/foot.php';
?>