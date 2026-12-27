<?php
require_once __DIR__ . '/lib/catalog.php';
require_admin();

/** @param array<string,mixed> $input
 * @return array{name:string,cena:int,rating:int,money:int,level:int,count:int,time:int,time_soil:int}|null
 */
function admin_fish_values(array $input): ?array
{
    if (array_key_exists('rost',$input) || array_key_exists('work',$input) || !is_string($input['name'] ?? null)) return null;
    $name=trim($input['name']);
    if ($name==='' || mb_strlen($name,'UTF-8')>32) return null;
    $adminFishValues=['name'=>$name];
    foreach (['cena','rating','money','level','count','time','time_soil'] as $key) {
        $raw=$input[$key] ?? null;
        if (!is_string($raw) || $raw==='' || !ctype_digit($raw)) return null;
        $normal=ltrim($raw,'0'); if ($normal==='') $normal='0';
        $max=(string)PHP_INT_MAX;
        if (strlen($normal)>strlen($max) || (strlen($normal)===strlen($max) && strcmp($normal,$max)>0)) return null;
        $adminFishValues[$key]=(int)$normal;
    }
    if ($adminFishValues['level']<1 || $adminFishValues['count']<1 || $adminFishValues['time']<1) return null;
    return $adminFishValues;
}

function admin_fish_fields(?array $row): void
{
    foreach (['name'=>'Название рыбы','cena'=>'Цена запуска','level'=>'Уровень доступности','rating'=>'Опыт за запуск','money'=>'Доход за базовый улов','count'=>'Количество рыбы за вылов','time'=>'Время роста (секунды)','time_soil'=>'Время до подкормки (секунды)'] as $key=>$label) {
        $value=$row[$key] ?? '';
        echo hsc($label).':<br /><input name="'.hsc($key).'" type="text" maxlength="32" value="'.hsc((string)$value).'" /><br />';
    }
}

if (isset($_GET['del'], $_GET['ok'])) csrf_check();
if(isset($_GET['add']))
{
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Добавить</h1></div>";
echo '<div class="content"><div class="content block">';
if (isset($_POST['ok'])) {
    $adminFishValues=admin_fish_values($_POST);
    $tmp=$_FILES['inc']['tmp_name'] ?? null;
    $adminFishImageInfo=is_string($tmp) && is_uploaded_file($tmp) ? getimagesize($tmp) : false;
    if ($adminFishValues===null || !$adminFishImageInfo || !in_array($adminFishImageInfo[2],[IMAGETYPE_GIF,IMAGETYPE_JPEG,IMAGETYPE_PNG],true)) {
        err_game('Заполните все обязательные поля корректно и выберите изображение.');
    } else {
        $id=0; $adminFishImageWritten=false; $adminFishSaved=false;
        try {
            $adminFishSaved=catalog_write('fish',static function () use ($adminFishValues,$tmp,&$id,&$adminFishImageWritten): bool {
                $params=[$adminFishValues['name'],$adminFishValues['cena'],$adminFishValues['rating'],$adminFishValues['money'],$adminFishValues['level'],$adminFishValues['count'],$adminFishValues['time'],$adminFishValues['time_soil']];
                if (db_query('INSERT INTO `kolhoz_fish` (`name`,`cena`,`rating`,`money`,`level`,`count`,`time`,`time_soil`) VALUES (?,?,?,?,?,?,?,?)',$params)===false || mysqli_warning_count($GLOBALS['db'])!==0) return false;
                $id=db_insert_id(); $path="images/fish/$id.png";
                if (file_exists($path) || is_link($path)) return false;
                $adminFishImageWritten=safe_move_uploaded_file($tmp,$path);
                return $adminFishImageWritten;
            });
        } finally {
            if (!$adminFishSaved && $adminFishImageWritten) {
                // Callback может завершиться ошибкой после COMMIT; удаляем файл только после подтверждённого отката.
                try { $adminFishPresent=db_val('SELECT COUNT(*) FROM kolhoz_fish WHERE id=?',[$id]); }
                catch (Throwable $e) { $adminFishPresent=null; }
                if ($adminFishPresent!==null && (int)$adminFishPresent===0 && is_file("images/fish/$id.png") && !unlink("images/fish/$id.png")) throw new RuntimeException('Не удалось удалить временное изображение рыбы.');
            }
        }
        if (!$adminFishSaved) err_game('Не удалось сохранить рыбу.');
        else { header("Location: ?admin=$admin"); exit; }
    }
}
echo "<form method=\"post\" enctype='multipart/form-data'>".csrf_field()."\n";
admin_fish_fields(null);
echo "Изображение рыбы:<br/><input type='file' name='inc' /><br/>\n";
echo "<input value='Добавить' type='submit' name='ok' /><br />\n";
echo "</form></div>\n";
include_once 'inc/foot.php';
exit;
}





if(isset($_GET['edit']) && intval($_GET['edit'])!=NULL && ($edit=db_row("SELECT * FROM `kolhoz_fish` WHERE `id` = ?", [intval($_GET['edit'])])))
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
"images/fish/$edit[id].png");
header("Location:?admin=$admin&edit=$edit[id]"); exit;
}
}
echo "<form method=\"post\" enctype='multipart/form-data'>".csrf_field()."\n";
echo "Изображение рыбы:<br/><input type='file' name='inc' /><br/>\n";
echo "<input value='Сохранить' type='submit' name='ok' /></form><br />\n";
echo "</div>";
include_once 'inc/foot.php';
exit;
}

echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Редактировать</h1></div>";
echo '<div class="content"><div class="content block">';

if (isset($_POST['ok'])) {
    $adminFishValues=admin_fish_values($_POST);
    if ($adminFishValues===null) err_game('Заполните все обязательные поля рыбы корректно.');
    else {
        $adminFishSaved=catalog_write('fish',static function () use ($adminFishValues,$edit): bool {
            $params=[$adminFishValues['name'],$adminFishValues['cena'],$adminFishValues['rating'],$adminFishValues['money'],$adminFishValues['level'],$adminFishValues['count'],$adminFishValues['time'],$adminFishValues['time_soil'],(int)$edit['id']];
            return db_query('UPDATE `kolhoz_fish` SET `name`=?,`cena`=?,`rating`=?,`money`=?,`level`=?,`count`=?,`time`=?,`time_soil`=? WHERE `id`=?',$params)!==false && mysqli_warning_count($GLOBALS['db'])===0;
        });
        if (!$adminFishSaved) err_game('Не удалось сохранить рыбу.');
        else { header("Location:?admin=$admin"); exit; }
    }
}
echo "<ul>";
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='images/fish/$edit[id].png' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "<a href='?admin=$admin&edit=$edit[id]&change_images'>Заменить изображение</a>";
echo "</div></li></ul><div style='clear:both'></div>";
echo "<form method=\"post\">".csrf_field()."\n";
admin_fish_fields($edit);
echo "<input value='Сохранить' type='submit' name='ok' /></form>\n";
echo "<div><br/>&raquo; <a href='?admin=$admin&del=$edit[id]'>Удалить</a></div>";
echo "</div>";
include_once 'inc/foot.php';
exit;
}



if(isset($_GET['del']) && intval($_GET['del'])!=NULL && ($del=db_row("SELECT * FROM `kolhoz_fish` WHERE `id` = ?", [intval($_GET['del'])])))
{
if(isset($_GET['ok']))
{
if (!catalog_write('fish', static fn(): bool => db_query('DELETE FROM `kolhoz_fish` WHERE `id` = ?', [(int)$del['id']])!==false)) throw new RuntimeException('Catalog write failed.');
db_query("UPDATE `kolhoz_prud` SET `id_fish` = '0' WHERE `id_fish` = '$del[id]'");
unlink("images/fish/$del[id].png");
header("Location:?admin=$admin"); exit;
}
podtv("?admin=$admin&del=$del[id]&ok".csrf_q(),"?admin=$admin");
include_once 'inc/foot.php';
exit;
}


echo "<div class='event'><h1><a href='?admin=list'>Админка</a> / $admin_name</h1></div>";
echo '<div class="content"><div class="content block">';

$k_post = db_result(db_query("SELECT COUNT(*) FROM `kolhoz_fish`"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_query("SELECT * FROM `kolhoz_fish` ORDER BY `level` ASC LIMIT $start, $set[p_str]");
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<a href='?admin=$admin&edit=$post[id]&change_images'><img width='48' height='48' src='images/fish/$post[id].png' alt='o' class='portrait'></a>";
echo "<div class='small'>";
echo "<a href='?admin=$admin&edit=$post[id]'><span>".hsc($post['name'])."</span></a><span class='minor'>, цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[cena]</span></span> (доступно с $post[level] уровня</span>)</div><div class='minor small'><span></span>Доход: <span><img width='16' height='16' src='images/icons/money.png' alt='o'> <span
class='title'>$post[money]</span></span><!--, Опыт за кормление: <img width='16' height='16' src='images/icons/experience.png' alt='o'>
<span>$post[rating]</span></span>,!--> Опыт за выращивание: <img width='16' height='16' src='images/icons/experience.png' alt='o'><span> $post[rating]</span></span></div></li>";
}
if ($k_page>1)str("?admin=$admin&",$k_page,$page); // Вывод страниц
echo "<li>&raquo; <a href='?admin=$admin&add'>Добавить рыбу</a></li>";
echo "</ul></div>";
include_once 'inc/foot.php';
exit;
?>