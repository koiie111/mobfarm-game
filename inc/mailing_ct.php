<?php 
if(isset($_POST['text']))
{
$text=$_POST['text'];
if(strlen2($text)<1)echo err_game("Введите текст рассылки.");
else
{
if(isset($_POST['onlyDirection']) && in_array($_POST['onlyDirection'], ['1', 'on'], true))$d=" AND (`status` < '3' OR `status` = '3')";else $d=NULL;
$q=db_querll("SELECT * FROM `kolhoz_collective_user` WHERE `id_collective` = '$ct[id]' AND `id_user` != '$ku[id]'$d");
$msg="Рассылка колхоза
$text";
while($post=db_fetch_array($q))
{
$uk=db_fetch_array(db_querll("SELECT * FROM `kolhoz_user` WHERE `id` = '$post[id_user]'"));
if (!$uk) continue;
db_querll("INSERT INTO `kolhoz_mail` SET `id_user` = '$uk[id]', `id_kont` = '$ku[id]', `msg` = '".my_esc($msg)."', `time` = '$time', `type` = 'to'");
}
header("Location:?collective=$ct[id]");
exit;
}
}
echo "<div class='event'><h1><a href='?collective=$ct[id]'>".hsc($ct['name'])."</a> / Почтамт</h1></div>
<div class='content'>
<div class='content block'>
<div></div>
<div class='minor'>На почтамте Вы можете написать письмо и разослать его всем участникам вашего колхоза.</div>";
echo "<form method='post'>".csrf_field()."
<div>
<label>
<input type='checkbox' name='onlyDirection'>
Правлению колхоза
</label>
</div>
<div>
<label>Текст рассылки:<br>
<textarea rows='5' class='wide' name='text'></textarea>
</label>
</div>
<div>
<input type='submit' value='Отправить'>
</div>
</form>
</div>";
include_once 'inc/foot.php';
?>