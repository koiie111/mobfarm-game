<?php
require_once __DIR__ . '/lib/catalog_image.php';
require_once __DIR__ . '/lib/catalog.php';
if($ku['id']==1 || $ku['id']==116){
if(isset($_GET['add']))
{
if(isset($_POST['submited']) && isset($_POST['name']) && isset($_FILES['file']))
{
if($ku['id']==1 || $ku['id']==116){
$name=is_string($_POST['name']) ? $_POST['name'] : '';
$name=str_replace(' ','',$name);
$q=explode(',',$name);
$count=0;
$name=NULL;
foreach($q as $key => $value)
{
if($value!=NULL){$name=($name!=NULL?$name.",":null)."$value";$count++;}
}
$type=$_FILES['file']['type'];
if ($type!='image/jpeg' && $type!='image/jpg' && $type!='image/gif' && $type!='image/png')err_game('Это не картинка');
elseif($count==0)err_game("Введите хоть одно название.");
else
{
$tmp = $_FILES['file']['tmp_name'];
$format = is_uploaded_file($tmp) ? @getimagesize($tmp) : false;
$ext = $format ? [IMAGETYPE_GIF => 'gif', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'][$format[2]] ?? null : null;
if ($ext === null) err_game('Это не картинка');
else {
    $img = bin2hex(random_bytes(16)).'.'.$ext;
    if (!safe_move_uploaded_file($tmp, "images/smiles/$img")) err_game('Не удалось сохранить картинку');
    else {
        if (!catalog_write('smiles', static fn(): bool => db_querll("INSERT INTO `kolhoz_smiles` SET `name` = ?, `img` = ?", [$name, $img])!==false)) throw new RuntimeException('Catalog write failed.');
        header("Location: ?smiles");
        exit;
    }
}
}
}
}
?>
<?php 
echo "<div class='s1s2'>404 error!</div>";

}
elseif(isset($_GET['delete']) && db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_smiles` WHERE `id` = ?", [intval($_GET['delete'])]),0)!=0 && $ku['id']==1)
{
csrf_check();
$smileDeleteId=(int)$_GET['delete'];
$smileDeleteImage=null;
if (!catalog_write('smiles', static function () use ($smileDeleteId, &$smileDeleteImage): bool {
    $row=db_row('SELECT `img` FROM `kolhoz_smiles` WHERE `id` = ? FOR UPDATE', [$smileDeleteId]);
    if ($row===null) return true;
    $smileDeleteImage=$row['img'];
    return db_exec('DELETE FROM `kolhoz_smiles` WHERE `id` = ?', [$smileDeleteId])===1;
})) throw new RuntimeException('Не удалось удалить смайл.');
$smileDeletePath=catalog_smile_image($smileDeleteImage);
if ($smileDeletePath!=='images/noimage.svg' && !unlink($smileDeletePath)) throw new RuntimeException('Не удалось удалить изображение смайла.');
unset($smileDeleteId,$smileDeleteImage,$smileDeletePath);
header("Location:?smiles&".passgen());
exit;
}
elseif(isset($_GET['edit']) && db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_smiles` WHERE `id` = ?", [intval($_GET['edit'])]),0)!=0 && $ku['id']==1)
{
$smile=db_fetch_array(db_querll("SELECT * FROM `kolhoz_smiles` WHERE `id` = ?", [intval($_GET['edit'])]));
if(isset($_POST['submited']) && isset($_POST['name']))
{
$name=is_string($_POST['name']) ? $_POST['name'] : '';
$name=str_replace(' ','',$name);
$q=explode(',',$name);
$count=0;
$name=NULL;
foreach($q as $key => $value)
{
if($value!=NULL){$name=($name!=NULL?$name.",":null)."$value";$count++;}
}
if($count==0)err_game("Введите хоть одно название.");
else
{
if (!catalog_write('smiles', static fn(): bool => db_querll("UPDATE `kolhoz_smiles` SET `name` = ? WHERE `id` = ?", [$name, (int)$smile['id']])!==false)) throw new RuntimeException('Catalog write failed.');
header("Location: ?smiles");
exit;
}
}
?>
<?php 
echo "404 error";
return ROUTE_RENDERED;
}
}
?>
<?php 
$q=db_querll("SELECT * FROM `kolhoz_smiles` ORDER BY `id` ASC");
while($post=db_fetch_array($q))
{
$n=explode(',',$post['name']);
$nn=NULL;
foreach($n as $key => $value)
{
$nn=($nn!=NULL?$nn." или ":null)."$value";
}
$post['name']=$nn;
echo "<div class='content block'><li><img src='".hsc(catalog_smile_image($post['img']))."' alt='o'> ".($ku['id']==1?"<a href='?smiles&edit=$post[id]'>":null)."".hsc($post['name'])."".($ku['id']==1?"</a>":null)."".($ku['id']==1?" <a href='?smiles&delete=$post[id]".csrf_q()."'>[удалить]</a>":null)."</li></div>";
}
if($ku['id']==1)echo "    ";
echo "</ul>";
return ROUTE_RENDERED;
?>
