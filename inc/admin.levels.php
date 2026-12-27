<?php
require_once __DIR__ . '/lib/catalog.php';
require_admin();
if (isset($_GET['del'], $_GET['ok'])) csrf_check();
if(isset($_GET['add']))
{
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Добавить</h1></div>";
echo '<div class="content"><div class="content block">';
if(isset($_POST['ok']) && !isset($_POST['level'], $_POST['rating'], $_POST['rubies'])) { err_game('Заполните все обязательные поля.'); }
elseif(isset($_POST['ok']))
{
$level=intval($_POST['level']);
$rating=intval($_POST['rating']);
$rubies=intval($_POST['rubies']);
if(!is_numeric($level) || strlen2($level)<1){$err=1;err_game('Неверный уровень');}
if(!is_numeric($rating) || strlen2($rating)<1){$err=1;err_game('Неверное к-тво опыта');}
if(!is_numeric($rubies) || strlen2($rubies)<1){$err=1;err_game('Неверное к-тво рубинов');}
if (!isset($err))
{
if (!catalog_write('level', static fn(): bool => db_querll("INSERT INTO `kolhoz_level` SET `level` = ?, `rating` = ?, `rubies` = ?", [intval($level), intval($rating), intval($rubies)])!==false)) throw new RuntimeException('Catalog write failed.');
header("location: ?admin=$admin"); exit;
}
}
echo "<form method=\"post\">".csrf_field()."\n";
echo "Номер уровня:<br /><input name=\"level\" type=\"text\" maxlength='32' value='' /><br />\n";
echo "К-тво опыта, нужное для перехода на уровень:<br /><input name=\"rating\" type=\"text\" maxlength='32' value=''/><br />\n";
echo "Вознаграждение(рубины):<br /><input name=\"rubies\" type=\"text\" maxlength='32' value='' /><br />\n";
echo "<input value='Добавить' type='submit' name='ok' /><br />\n";
echo "</form>\n";
echo "</div>";
include_once 'inc/foot.php';
exit;
}





if(isset($_GET['edit']) && intval($_GET['edit'])!=NULL && ($edit=db_row("SELECT * FROM `kolhoz_level` WHERE `id` = ?", [intval($_GET['edit'])])))
{
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Редактировать</h1></div>";
echo '<div class="content"><div class="content block">';
if(isset($_POST['ok']) && !isset($_POST['level'], $_POST['rating'], $_POST['rubies'])) { err_game('Заполните все обязательные поля.'); }
elseif(isset($_POST['ok']))
{
$level=intval($_POST['level']);
$rating=intval($_POST['rating']);
$rubies=intval($_POST['rubies']);
if(!is_numeric($level) || strlen2($level)<1){$err=1;err_game('Неверный уровень');}
if(!is_numeric($rating) || strlen2($rating)<1){$err=1;err_game('Неверное к-тво опыта');}
if(!is_numeric($rubies) || strlen2($rubies)<1){$err=1;err_game('Неверное к-тво рубинов');}
if (!isset($err))
{
if (!catalog_write('level', static fn(): bool => db_querll('UPDATE `kolhoz_level` SET `level` = ?, `rating` = ?, `rubies` = ? WHERE `id` = ?', [intval($level), intval($rating), intval($rubies),(int)$edit['id']])!==false)) throw new RuntimeException('Catalog write failed.');
header("Location:?admin=$admin"); exit;
}
}
echo "<form method=\"post\">".csrf_field()."\n";
echo "Номер уровня:<br /><input name=\"level\" type=\"text\" maxlength='32' value='$edit[level]' /><br />\n";
echo "К-тво опыта, нужное для перехода на уровень:<br /><input name=\"rating\" type=\"text\" maxlength='32' value='$edit[rating]'/><br />\n";
echo "Вознаграждение(рубины):<br /><input name=\"rubies\" type=\"text\" maxlength='32' value='$edit[rubies]' /><br />\n";
echo "<input value='Сохранить' type='submit' name='ok' /></form>\n";
echo "<div><br/>&raquo; <a href='?admin=$admin&del=$edit[id]'>Удалить</a></div>";
echo "</div>";
include_once 'inc/foot.php';
exit;
}



if(isset($_GET['del']) && ($del=db_row("SELECT * FROM `kolhoz_level` WHERE `id` = ?", [intval($_GET['del'])])))
{
if(isset($_GET['ok']))
{
if (!catalog_write('level', static fn(): bool => db_querll('DELETE FROM `kolhoz_level` WHERE `id` = ?', [(int)$del['id']])!==false)) throw new RuntimeException('Catalog write failed.');
header("Location:?admin=$admin"); exit;
}
podtv("?admin=$admin&del=$del[id]&ok".csrf_q(),"?admin=$admin");
echo "</div>";
include_once 'inc/foot.php';
exit;
}

echo "<div class='event'><h1><a href='?admin=list'>Админка</a> / $admin_name</h1></div>";
echo '<div class="content"><div class="content block">';


$adminLevelsDisplay=catalog_display_rows('level');
$k_post=count($adminLevelsDisplay);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$adminLevelsPage=array_slice(array_reverse($adminLevelsDisplay),$start,(int)$set['p_str']);
foreach($adminLevelsPage as $post)
{
echo "<li><a href='?admin=$admin&edit=$post[id]'><span>$post[level] уровень</span></a> (<img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span>$post[rubies]</span> <img width='16' height='16' src='images/icons/experience.png' alt='o'>
<span>".rating($post['rating'])."</span>)</li>";
}
if ($k_page>1)str("?admin=$admin&",$k_page,$page); // Вывод страниц
echo "<div><a href='?admin=$admin&add'>Добавить уровень</a></div>";
echo "</ul></div>";
include_once 'inc/foot.php';
exit;
?>