<?php
require_once __DIR__ . '/lib/catalog.php';
require_admin();
if (isset($_GET['del'], $_GET['ok'])) csrf_check();
if(isset($_GET['cat']) && intval($_GET['cat'])!=NULL && ($cat=db_row("SELECT * FROM `kolhoz_gift_cat` WHERE `id` = ?", [intval($_GET['cat'])])))
{
if(isset($_GET['add']))
{
echo "<div class='event'><h1><a href='?admin=$admin&cat=$cat[id]'>".hsc($cat['name'])."</a> / Добавить</h1></div>";
echo '<div class="content"><div class="content block">';
if(isset($_POST['ok']) && !isset($_POST['name'], $_POST['cena'])) { err_game('Заполните все обязательные поля.'); }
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
$cena=intval($_POST['cena']);
if(!is_numeric($cena) || strlen2($cena)<1){$err=1;err_game('Неверная цена');}
if(!isset($err))
{
$tmp = $_FILES['file']['tmp_name'];
$id=0;
if (!catalog_write('gift', static function () use ($name,$cena,$cat,&$id): bool {
    if (db_query('INSERT INTO `kolhoz_gift` SET `name` = ?, `cena` = ?, `id_cat` = ?', [$name, intval($cena),(int)$cat['id']])===false) return false;
    $id=db_insert_id();
    return true;
})) throw new RuntimeException('Catalog write failed.');
safe_move_uploaded_file($tmp, 
"images/gifts/$id.png");
chmod("images/gifts/$id.png",0644);
header("location: ?admin=$admin&cat=$cat[id]"); exit;
}
}
echo "<form method=\"post\" enctype='multipart/form-data'>".csrf_field()."\n";
echo "Название подарка:<br /><input name=\"name\" type=\"text\" maxlength='32' value='' /><br />\n";
echo "Цена:<br /><input name=\"cena\" type=\"text\" maxlength='32' value='' /><br />\n";
echo "Изображение подарка(потом можно изменить):<br/><input type='file' name='file' /><br/>\n";
echo "<input value='Добавить' type='submit' name='ok' /><br />\n";
echo "</form>\n";
echo "</div>";
include_once 'inc/foot.php';
exit;
}





if(isset($_GET['edit']) && intval($_GET['edit'])!=NULL && ($edit=db_row("SELECT * FROM `kolhoz_gift` WHERE `id` = ?", [intval($_GET['edit'])])))
{


if(isset($_GET['change_img']))
{
echo "<div class='event'><h1><a href='?admin=$admin&cat=$cat[id]'>".hsc($cat['name'])."</a> / Заменить изображение</h1></div>";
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
if (is_file("images/gifts/$edit[id].png")) unlink("images/gifts/$edit[id].png");
safe_move_uploaded_file($tmp, 
"images/gifts/$edit[id].png");
chmod("images/gifts/$edit[id].png",0644);
header("Location:?admin=$admin&cat=$cat[id]&edit=$edit[id]"); exit;
}
}
echo "<form method=\"post\" enctype='multipart/form-data'>".csrf_field()."\n";
echo "Изображение подарка:<br/><input type='file' name='file' /><br/>\n";
echo "<input value='Сохранить' type='submit' name='ok' /></form><br />\n";
echo "</div>";
include_once 'inc/foot.php';
exit;
}

echo "<div class='event'><h1><a href='?admin=$admin&cat=$cat[id]'>".hsc($cat['name'])."</a> / Редактировать</h1></div>";
echo '<div class="content"><div class="content block">';

if(isset($_POST['ok']) && !isset($_POST['name'], $_POST['cena'])) { err_game('Заполните все обязательные поля.'); }
elseif(isset($_POST['ok']))
{
$name=(string)$_POST['name'];
if(strlen2($name)<1){$err=1;err_game('Слишком короткое название');}
$cena=intval($_POST['cena']);
if(!is_numeric($cena) || strlen2($cena)<1){$err=1;err_game('Неверная цена');}
if (!isset($err))
{
if (!catalog_write('gift', static fn(): bool => db_query('UPDATE `kolhoz_gift` SET `name` = ?, `cena` = ? WHERE `id` = ?', [$name, intval($cena),(int)$edit['id']])!==false)) throw new RuntimeException('Catalog write failed.');
header("Location:?admin=$admin&cat=$cat[id]"); exit;
}
}
echo "<ul>";
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='images/gifts/$edit[id].png' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "<a href='?admin=$admin&cat=$cat[id]&edit=$edit[id]&change_img'>Заменить изображение</a>";
echo "</div></li></ul><div style='clear:both'></div>";
echo "<form method=\"post\">".csrf_field()."\n";
echo "Название подарка:<br /><input name=\"name\" type=\"text\" maxlength='32' value='".hsc($edit['name'])."' /><br />\n";
echo "Цена:<br /><input name=\"cena\" type=\"text\" maxlength='32' value='$edit[cena]' /><br />\n";
echo "<input value='Добавить' type='submit' name='ok' /></form>\n";
echo "<div><br/>&raquo; <a href='?admin=$admin&cat=$cat[id]&del=$edit[id]'>Удалить</a></div>";
echo "</div>";
include_once 'inc/foot.php';
exit;
}



if(isset($_GET['del']) && intval($_GET['del'])!=NULL && ($del=db_row("SELECT * FROM `kolhoz_gift` WHERE `id` = ?", [intval($_GET['del'])])))
{
if(isset($_GET['ok']))
{
if (!catalog_write('gift', static fn(): bool => db_query('DELETE FROM `kolhoz_gift` WHERE `id` = ?', [(int)$del['id']])!==false)) throw new RuntimeException('Catalog write failed.');
db_query("DELETE FROM `kolhoz_gifts` WHERE `id_gift` = '$del[id]'");
if (is_file("images/gifts/$del[id].png")) unlink("images/gifts/$del[id].png");
header("Location:?admin=$admin&cat=$cat[id]"); exit;
}
podtv("?admin=$admin&cat=$cat[id]&del=$del[id]&ok".csrf_q(),"?admin=$admin&cat=$cat[id]");
include_once 'inc/foot.php';
exit;
}

echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / ".hsc($cat['name'])."</h1></div>";
echo '<div class="content"><div class="content block">';


$k_post = db_result(db_query("SELECT COUNT(*) FROM `kolhoz_gift` WHERE `id_cat` = '$cat[id]'"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_query("SELECT * FROM `kolhoz_gift` WHERE `id_cat` = '$cat[id]' ORDER BY `id` DESC LIMIT $start, $set[p_str]");
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<a href='?admin=$admin&cat=$cat[id]&edit=$post[id]&change_img'><img width='48' height='48' src='images/gifts/$post[id].png' alt='o' class='portrait'></a>";
echo "<div class='small'>";
echo "<a href='?admin=$admin&cat=$cat[id]&edit=$post[id]'><span>".hsc($post['name'])."</span></a><span class='minor'>, цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[cena]</span></span></div><div style='clear:both'></div></li>";
}
if ($k_page>1)str("?admin=$admin&cat=$cat[id]&",$k_page,$page); // Вывод страниц
echo "<div>&raquo; <a href='?admin=$admin&cat=$cat[id]&add'>Добавить подарок</a></div>";
echo "</ul></div>";
include_once 'inc/foot.php';
exit;
}

elseif(isset($_GET['edit']) && intval($_GET['edit'])!=NULL && ($edit=db_row("SELECT * FROM `kolhoz_gift_cat` WHERE `id` = ?", [intval($_GET['edit'])])))
{
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Редактировать</h1></div>";
echo '<div class="content"><div class="content block">';
if(isset($_POST['ok']) && !isset($_POST['name'])) { err_game('Заполните все обязательные поля.'); }
elseif(isset($_POST['ok']))
{
$name=(string)$_POST['name'];
if(strlen2($name)<1){$err=1;err_game('Слишком короткое название');}
if (!isset($err))
{
db_query("UPDATE `kolhoz_gift_cat` SET `name` = ? WHERE `id` = '$edit[id]'", [$name]);
header("Location:?admin=$admin"); exit;
}
}

echo "<form method=\"post\">".csrf_field()."\n";
echo "Название категории:<br /><input name=\"name\" type=\"text\" maxlength='32' value='".hsc($edit['name'])."' /><br />\n";
echo "<input value='Сохранить' type='submit' name='ok' /></form><br />\n";
echo "</div>";
include_once 'inc/foot.php';
exit;
}
elseif(isset($_GET['add']))
{
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Добавить</h1></div>";
echo '<div class="content"><div class="content block">';
if(isset($_POST['ok']) && !isset($_POST['name'])) { err_game('Заполните все обязательные поля.'); }
elseif(isset($_POST['ok']))
{
$name=(string)$_POST['name'];
if(strlen2($name)<1){$err=1;err_game('Слишком короткое название');}
if (!isset($err))
{
db_query("INSERT INTO `kolhoz_gift_cat` SET `name` = ?", [$name]);
header("Location:?admin=$admin"); exit;
}
}

echo "<form method=\"post\">".csrf_field()."\n";
echo "Название категории:<br /><input name=\"name\" type=\"text\" maxlength='32' value='' /><br />\n";
echo "<input value='Добавить' type='submit' name='ok' /></form>\n";
echo "</div>";
include_once 'inc/foot.php';
exit;
}
if(isset($_GET['del']) && intval($_GET['del'])!=NULL && ($del=db_row("SELECT * FROM `kolhoz_gift_cat` WHERE `id` = ?", [intval($_GET['del'])])))
{
if(isset($_GET['ok']))
{
$q=db_query("SELECT * FROM `kolhoz_gift` WHERE `id_cat` = '$del[id]'");
while($post=db_fetch_array($q))
{
if (!catalog_write('gift', static fn(): bool => db_query('DELETE FROM `kolhoz_gift` WHERE `id` = ?', [(int)$post['id']])!==false)) throw new RuntimeException('Catalog write failed.');
db_query("DELETE FROM `kolhoz_gifts` WHERE `id_gift` = '$post[id]'");
if (is_file("images/gifts/$post[id].png")) unlink("images/gifts/$post[id].png");
}
db_query("DELETE FROM `kolhoz_gift_cat` WHERE `id` = '$del[id]'");
header("Location:?admin=$admin"); exit;
}
podtv("?admin=admin&del=$del[id]&ok".csrf_q(),"?admin=$admin");
include_once 'inc/foot.php';
exit;
}
echo "<div class='event'><h1><a href='?admin=list'>Админка</a> / $admin_name</h1></div>";
echo '<div class="content"><div class="content block">';
$k_post = db_result(db_query("SELECT COUNT(*) FROM `kolhoz_gift_cat`"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_query("SELECT * FROM `kolhoz_gift_cat` ORDER BY `id` DESC LIMIT $start, $set[p_str]");
while($post=db_fetch_array($q))
{
echo "<li><img src='images/icons/gift.png' alt='o' width='16' height='16'> <a href='?admin=$admin&cat=$post[id]'><span>".hsc($post['name'])."</span></a> <a hrer=''></li>";
}
if ($k_page>1)str("?admin=admin&",$k_page,$page); // Вывод страниц
echo "<div>&raquo; <a href='?admin=$admin&add'>Добавить категорию</a></div>";
echo "</div>";
include_once 'inc/foot.php';
exit;
?>