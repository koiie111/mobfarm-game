<?php
require_once __DIR__ . '/lib/catalog.php';
require_admin();
if (isset($_GET['del'], $_GET['ok'])) csrf_check();
if(isset($_GET['add']))
{
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Добавить</h1></div>";
echo '<div class="content"><div class="content block">';
if(isset($_POST['ok']) && !isset($_POST['cena'], $_POST['level'], $_POST['money'], $_POST['name'], $_POST['rating'], $_POST['work']))
{
err_game('Заполните все обязательные поля.');
}
elseif(isset($_POST['ok']))
{
if(isset($_FILES['file']))
{
$type = $_FILES['file']['type'];
if ($type!=='image/jpeg' && $type!=='image/jpg' && $type!=='image/gif' && $type!=='image/png'){$err=1;err_game('Это не картинка');}
}
else {$err=1;err_game('Выберите картинку');}
$name=(string)$_POST['name'];
if(strlen2($name)<1){$err=1;err_game('Слишком короткое название');}
$work=(string)$_POST['work'];
if(strlen2($work)<1){$err=1;err_game('Слишком короткое название');}
$cena=intval($_POST['cena']);
$money=intval($_POST['money']);
$rating=intval($_POST['rating']);
$level=intval($_POST['level']);
if(!is_numeric($money) || strlen2($money)<1){$err=1;err_game('Неверный доход');}
if(!is_numeric($cena) || strlen2($cena)<1){$err=1;err_game('Неверная цена');}
if(!is_numeric($rating) || strlen2($rating)<1){$err=1;err_game('Неверный опыт');}
if(!is_numeric($level) || strlen2($level)<1){$err=1;err_game('Неверный уровень доступности');}
if (!isset($err))
{
$tmp = $_FILES['file']['tmp_name'];
$id=0;
if (!catalog_write('pet', static function () use ($name,$cena,$rating,$money,$level,$work,&$id): bool {
    if (db_querll("INSERT INTO `kolhoz_pet` SET `name` = ?, `cena` = ?, `rating` = ?, `money` = ?, `level` = ?, `work` = ?", [$name, intval($cena), intval($rating), intval($money), intval($level), $work])===false) return false;
    $id=db_insert_id();
    return true;
})) throw new RuntimeException('Catalog write failed.');
safe_move_uploaded_file($tmp, 
"images/pets/$id.png");
header("location: ?admin=$admin"); exit;
}
}
echo "<form method=\"post\" enctype='multipart/form-data'>".csrf_field()."\n";
echo "Название животного:<br /><input name=\"name\" type=\"text\" maxlength='32' value='' /><br />\n";echo "Вид работы:<br /><input name=\"work\" type=\"text\" maxlength='32' value='' /><br />\n";echo "Цена:<br /><input name=\"cena\" type=\"text\" maxlength='32' value='' /><br />\n";echo "Уровень доступности:<br /><input name=\"level\" type=\"text\" maxlength='32' value=''/><br />\n";echo "Опыт:<br /><input name=\"rating\" type=\"text\" maxlength='32' value=''/><br />\n";echo "Доход:<br /><input name=\"money\" type=\"text\" maxlength='32' value=''/><br />\n";echo "Изображение животного(потом можно изменить):<br/><input type='file' name='file' /><br/>\n";
echo "<input value='Добавить' type='submit' name='ok' /><br />\n";
echo "</form></div>\n";
include_once 'inc/foot.php';
exit;
}





if(isset($_GET['edit']) && intval($_GET['edit'])!=NULL && ($edit=db_row("SELECT * FROM `kolhoz_pet` WHERE `id` = ?", [intval($_GET['edit'])])))
{


if(isset($_GET['change_img']))
{
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Заменить изображение</h1></div>";
echo '<div class="content"><div class="content block">';
if(isset($_POST['ok']))
{
if(isset($_FILES['file']))
{
$type = $_FILES['file']['type'];
if ($type!=='image/jpeg' && $type!=='image/jpg' && $type!=='image/gif' && $type!=='image/png'){$err=1;err_game('Это не картинка');}
}
else {$err=1;err_game('Выберите картинку');}
if (!isset($err))
{
$tmp = $_FILES['file']['tmp_name'];
unlink("images/pets/$edit[id].png");
safe_move_uploaded_file($tmp, 
"images/pets/$edit[id].png");
header("Location:?admin=$admin&edit=$edit[id]"); exit;
}
}
echo "<form method=\"post\" enctype='multipart/form-data'>".csrf_field()."\n";
echo "Изображение животного:<br/><input type='file' name='file' /><br/>\n";
echo "<input value='Сохранить' type='submit' name='ok' /></form><br />\n";
echo "</div>";
include_once 'inc/foot.php';
exit;
}

echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Редактировать</h1></div>";
echo '<div class="content"><div class="content block">';

if(isset($_POST['ok']) && !isset($_POST['cena'], $_POST['level'], $_POST['money'], $_POST['name'], $_POST['rating'], $_POST['work']))
{
err_game('Заполните все обязательные поля.');
}
elseif(isset($_POST['ok']))
{
$name=(string)$_POST['name'];
if(strlen2($name)<1){$err=1;err_game('Слишком короткое название');}
$work=(string)$_POST['work'];
if(strlen2($work)<1){$err=1;err_game('Слишком короткое название');}
$cena=intval($_POST['cena']);
$money=intval($_POST['money']);
$rating=intval($_POST['rating']);
$level=intval($_POST['level']);
if(!is_numeric($money) || strlen2($money)<1){$err=1;err_game('Неверный доход');}
if(!is_numeric($cena) || strlen2($cena)<1){$err=1;err_game('Неверная цена');}
if(!is_numeric($rating) || strlen2($rating)<1){$err=1;err_game('Неверный опыт');}
if(!is_numeric($level) || strlen2($level)<1){$err=1;err_game('Неверный уровень доступности');}
if (!isset($err))
{
if (!catalog_write('pet', static function () use ($name,$cena,$rating,$money,$level,$work,$edit): bool {
    return db_querll("UPDATE `kolhoz_pet` SET `name` = ?, `cena` = ?, `rating` = ?, `money` = ?, `level` = ?, `work` = ? WHERE `id` = ?", [$name, intval($cena), intval($rating), intval($money), intval($level), $work,(int)$edit['id']])!==false;
})) throw new RuntimeException('Catalog write failed.');
header("Location:?admin=$admin"); exit;
}
}
echo "<ul>";
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='images/pets/$edit[id].png' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "<a href='?admin=$admin&edit=$edit[id]&change_img'>Заменить изображение</a>";
echo "</div></li></ul><div style='clear:both'></div>";
echo "<form method=\"post\">".csrf_field()."\n";
echo "Название животного:<br /><input name=\"name\" type=\"text\" maxlength='32' value='".hsc($edit['name'])."' /><br />\n";
echo "Вид работы:<br /><input name=\"work\" type=\"text\" maxlength='32' value='$edit[work]' /><br />\n";
echo "Цена:<br /><input name=\"cena\" type=\"text\" maxlength='32' value='$edit[cena]' /><br />\n";
echo "Уровень доступности:<br /><input name=\"level\" type=\"text\" maxlength='32' value='$edit[level]'/><br />\n";
echo "Опыт:<br /><input name=\"rating\" type=\"text\" maxlength='32' value='$edit[rating]'/><br />\n";
echo "Доход:<br /><input name=\"money\" type=\"text\" maxlength='32' value='$edit[money]'/><br />\n";
echo "<input value='Сохранить' type='submit' name='ok' /></form>\n";
echo "<div><br/>&raquo; <a href='?admin=$admin&del=$edit[id]'>Удалить</a></div>";
echo "</div>";
include_once 'inc/foot.php';
exit;
}



if(isset($_GET['del']) && intval($_GET['del'])!=NULL && ($del=db_row("SELECT * FROM `kolhoz_pet` WHERE `id` = ?", [intval($_GET['del'])])))
{
if(isset($_GET['ok']))
{
if (!catalog_write('pet', static fn(): bool => db_querll('DELETE FROM `kolhoz_pet` WHERE `id` = ?', [(int)$del['id']])!==false)) throw new RuntimeException('Catalog write failed.');
db_querll("UPDATE `kolhoz_petground` SET `id_pet` = '0' WHERE `id_pet` = '$del[id]'");
unlink("images/pets/$del[id].png");
header("Location:?admin=$admin"); exit;
}
podtv("?admin=$admin&del=$del[id]&ok".csrf_q(),"?admin=$admin");
include_once 'inc/foot.php';
exit;
}


echo "<div class='event'><h1><a href='?admin=list'>Админка</a> / $admin_name</h1></div>";
echo '<div class="content"><div class="content block">';

$k_post = db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_pet`"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_querll("SELECT * FROM `kolhoz_pet` ORDER BY `id` DESC LIMIT $start, $set[p_str]");
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<a href='?admin=$admin&edit=$post[id]&change_img'><img width='48' height='48' src='images/pets/$post[id].png' alt='o' class='portrait'></a>";
echo "<div class='small'>";
echo "<a href='?admin=$admin&edit=$post[id]'><span>".hsc($post['name'])."</span></a><span class='minor'>, цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[cena]</span></span> (доступно с $post[level] уровня</span>)</div><div class='minor small'><span>".hsc($post['work'])."</span>, доход: <span><img width='16' height='16' src='images/icons/money.png' alt='o'> <span
class='title'>$post[money]</span></span>, опыт за одно кормление: <img width='16' height='16' src='images/icons/experience.png' alt='o'>
<span>$post[rating]</span></div></li>";
}
if ($k_page>1)str("?admin=$admin&",$k_page,$page); // Вывод страниц
echo "<li>&raquo; <a href='?admin=$admin&add'>Добавить животное</a></li>";
echo "</ul></div>";
include_once 'inc/foot.php';
exit;
?>