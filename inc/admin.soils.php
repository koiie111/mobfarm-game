<?php
require_once __DIR__ . '/lib/catalog.php';
require_admin();
if (isset($_GET['del'], $_GET['ok'])) csrf_check();
if(isset($_GET['add']))
{
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Добавить</h1></div>";
echo '<div class="content"><div class="content block">';
if(isset($_POST['ok']) && !isset($_POST['cena'], $_POST['level'], $_POST['name'], $_POST['rating'], $_POST['time']))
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
if(strlen2($name)<1){$err=1;err_game('Слишком короткое название удобрения');}
$cena=intval($_POST['cena']);
$timee=intval($_POST['time']);
$rating=intval($_POST['rating']);
$level=intval($_POST['level']);
if(!is_numeric($level) || strlen2($level)<1){$err=1;err_game('Неверный уровень доступности');}
if(!is_numeric($cena) || strlen2($cena)<1){$err=1;err_game('Неверная цена');}
if(!is_numeric($timee) || strlen2($timee)<1){$err=1;err_game('Неверное время ускорения роста');}
if(!is_numeric($rating) || strlen2($rating)<1){$err=1;err_game('Неверный опыт');}
$timee=60*$timee;
if (!isset($err))
{
$tmp = $_FILES['inc']['tmp_name'];
$id=0;
if (!catalog_write('soil', static function () use ($name,$cena,$timee,$rating,$level,&$id): bool {
    if (db_querll("INSERT INTO `kolhoz_soil` SET `name` = ?, `cena` = ?, `time` = ?, `rating` = ?, `level` = ?", [$name, intval($cena), intval($timee), intval($rating), intval($level)])===false) return false;
    $id=db_insert_id();
    return true;
})) throw new RuntimeException('Catalog write failed.');
safe_move_uploaded_file($tmp,
"images/soils/$id.png");
header("location: ?admin=$admin"); exit;
}
}
echo "<form method=\"post\" enctype='multipart/form-data'>".csrf_field()."\n";
echo "Название удобрения:<br /><input name=\"name\" type=\"text\" maxlength='32' value='' /><br />\n";
echo "Цена:<br /><input name=\"cena\" type=\"text\" maxlength='32' value='0' /><br />\n";
echo "Опыт:<br /><input name=\"rating\" type=\"text\" maxlength='32' value=''/><br />\n";
echo "Время ускорения роста(минут):<br /><input name=\"time\" type=\"text\" maxlength='32' value=''/><br />\n";
echo "Уровень доступности:<br /><input name=\"level\" type=\"text\" maxlength='32' value=''/><br />\n";
echo "Изображение удобрения(потом можно изменить):<br/><input type='inc' name='inc' /><br/>\n";
echo "<input value='Добавить' type='submit' name='ok' /><br />\n";
echo "</form></div>\n";
include_once 'inc/foot.php';
exit;
}





if(isset($_GET['edit']) && intval($_GET['edit'])!=NULL && ($edit=db_row("SELECT * FROM `kolhoz_soil` WHERE `id` = ?", [intval($_GET['edit'])])))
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


if(isset($_POST['ok']) && !isset($_POST['cena'], $_POST['level'], $_POST['name'], $_POST['rating'], $_POST['time']))
{
err_game('Заполните все обязательные поля.');
}
elseif(isset($_POST['ok']))
{
$name=(string)$_POST['name'];
if(strlen2($name)<1){$err=1;err_game('Слишком короткое название удобрения');}
$cena=intval($_POST['cena']);
$timee=intval($_POST['time']);
$rating=intval($_POST['rating']);
$level=intval($_POST['level']);
if(!is_numeric($level) || strlen2($level)<1){$err=1;err_game('Неверный уровень доступности');}
if(!is_numeric($cena) || strlen2($cena)<1){$err=1;err_game('Неверная цена');}
if(!is_numeric($timee) || strlen2($timee)<1){$err=1;err_game('Не�рное время ускорения роста');}
if(!is_numeric($rating) || strlen2($rating)<1){$err=1;err_game('Неверный опыт');}
$timee=60*$timee;
if (!isset($err))
{
if (!catalog_write('soil', static function () use ($name,$cena,$timee,$rating,$level,$edit): bool {
    return db_querll("UPDATE `kolhoz_soil` SET `name` = ?, `cena` = ?, `time` = ?, `rating` = ?, `level` = ? WHERE `id` = ?", [$name, intval($cena), intval($timee), intval($rating), intval($level),(int)$edit['id']])!==false;
})) throw new RuntimeException('Catalog write failed.');
header("Location:?admin=$admin"); exit;
}
}
echo "<ul>";
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='images/soils/$edit[id].png' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "<a href='?admin=$admin&edit=$edit[id]&change_images'>Заменить изображение</a>";
echo "</div></li></ul><div style='clear:both'></div>";
echo "<form method=\"post\">".csrf_field()."\n";
echo "Название удобрения:<br /><input name=\"name\" type=\"text\" maxlength='32' value='".hsc($edit['name'])."' /><br />\n";
echo "Цена:<br /><input name=\"cena\" type=\"text\" maxlength='32' value='$edit[cena]' /><br />\n";
echo "Опыт:<br /><input name=\"rating\" type=\"text\" maxlength='32' value='$edit[rating]'/><br />\n";
echo "Время ускорения роста(минут):<br /><input name=\"time\" type=\"text\" maxlength='32' value='".($edit['time']/60)."'/><br />\n";
echo "Уровень доступности:<br /><input name=\"level\" type=\"text\" maxlength='32' value='$edit[level]'/><br />\n";
echo "<input value='Сохранить' type='submit' name='ok' /></form>\n";
echo "<div><br/>&raquo; <a href='?admin=$admin&del=$edit[id]'>Удалить</a></div>";
echo "</div>";
include_once 'inc/foot.php';
exit;
}



if(isset($_GET['del']) && intval($_GET['del'])!=NULL && ($del=db_row("SELECT * FROM `kolhoz_soil` WHERE `id` = ?", [intval($_GET['del'])])))
{
if(isset($_GET['ok']))
{
if (!catalog_write('soil', static fn(): bool => db_querll('DELETE FROM `kolhoz_soil` WHERE `id` = ?', [(int)$del['id']])!==false)) throw new RuntimeException('Catalog write failed.');
unlink("images/soils/$del[id].png");
header("Location:?admin=$admin"); exit;
}
podtv("?admin=$admin&del=$del[id]&ok".csrf_q(),"?admin=$admin");
include_once 'inc/foot.php';
}

echo "<div class='event'><h1><a href='?admin=list'>Админка</a> / $admin_name</h1></div>";
echo '<div class="content"><div class="content block">';


$k_post = db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_soil`"),0);
if ($k_post==0)
{
echo "Список удобрений пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_querll("SELECT * FROM `kolhoz_soil` ORDER BY `id` DESC LIMIT $start, $set[p_str]");
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<a href='?admin=$admin&edit=$post[id]&change_images'><img width='48' height='48' src='images/soils/$post[id].png' alt='o' class='portrait'></a><div><span><a href='?admin=$admin&edit=$post[id]'>".hsc($post['name'])."</a></span><span class='minor'>, цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[cena]</span></span> (доступно с $post[level] уровня</span>)</div><div class='minor small'>Ускоряет рост на <span class='title'>".time_left($post['time'])."</span>,опыт: <img width='16' height='16' src='images/icons/experience.png' alt='o'> <span class='title'>$post[rating]</span></div><div style='clear:both'></div></li>";
}
if ($k_page>1)str("?admin=$admin&",$k_page,$page); // Вывод страниц
echo "<div>&raquo; <a href='?admin=$admin&add'>Добавить удобрение</a></div>";
echo "</ul></div>";
include_once 'inc/foot.php';
?>