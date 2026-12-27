<?php
require_admin();

if(isset($_GET['editicon']) && intval($_GET['editicon'])!=NULL && ($edit=db_row("SELECT `id` FROM `kolhoz_user` WHERE `id` = ?", [intval($_GET['editicon'])])))
{

	if (isset($_POST['ok'])) {
	   $upload = $_FILES['file'] ?? null;
       $par = $upload && $upload['error'] === UPLOAD_ERR_OK && is_uploaded_file($upload['tmp_name'])
           ? @getimagesize($upload['tmp_name']) : false;
	   if (!$upload || $upload['error'] === UPLOAD_ERR_NO_FILE) {
	       echo '<div class="event">Не выбран файл!</div>';
	   }
       elseif (!$par || !in_array($par[2], array(IMAGETYPE_GIF, IMAGETYPE_JPEG, IMAGETYPE_PNG), true)) {
           echo '<div class="event">Запрещенный формат файла!</div>';
       }
       elseif ($par[0] >540 || $par[1] > 540) {
	       echo '<div class="event">Расширение файла более чем 540x540px!</div>';
	   }
	   elseif ($upload['size'] > 5024 * 100) {
	       echo '<div class="event">Размер файла более чем 500кб!</div>';
	   }
	   else{
$foto = 'images/icons/'.$edit['id'].'.png';
          if (!safe_move_uploaded_file($upload['tmp_name'], $foto)) {
              echo '<div class="event">Не удалось сохранить изображение.</div>';
          } else {
//ikonka
db_query("UPDATE `kolhoz_user` SET `ikonka` = '".$edit['id']."' WHERE `id` = '$edit[id]'");
			   header("Location:?admin=iconupload&editicon=$edit[id]"); exit;
          }
	   }
	}

echo "<div class='event'><h1><a href='?admin=iconupload'>Админка</a> / $admin_name</h1></div>";
echo '<div class="content"><div class="content block">';


echo '
	      <FORM ENCTYPE="multipart/form-data" action="" method="POST">'.csrf_field().'

		  <br/>
		  <input class="reg" name="file" type="file"/>
		  <br/>
		  <input type="submit" name="ok" value="Загрузить"/>
	      </div></div></div>';







}else{
if(isset($_GET['oks']) && (isset($_POST['id']) or isset($_POST['nick']))){
$nick=(string)($_POST['nick'] ?? '');
$id=(string)($_POST['id'] ?? '');
if(($sank=db_row("SELECT `id` FROM `kolhoz_user` WHERE `nick` = ? or `id` = ?", [$nick, $id])))
{
header("Location:?admin=iconupload&editicon=$sank[id]"); exit;
} else echo err_game("Игрок не найден"); }
echo "<div class='content block'><form method=\"post\" action=\"?admin=iconupload&oks\" />".csrf_field()."\n";
echo "ID:<br /><input name=\"id\" type=\"text\" maxlength='32' value='' /><br />\n";
echo "или Ник:<br /><input name=\"nick\" type=\"text\" maxlength='32' value='' /><br />\n";
echo "<input value='Отправить' type='submit' name=\"oks\" /></form></div>\n";

}

?>
