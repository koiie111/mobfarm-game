<?php 
$x=db_querll("SELECT * FROM `obyv` ORDER BY `id` DESC");
while($row=db_fetch_assoc($x)){
if(isset($_GET['read_obyv']))
{
csrf_check();
db_querll("UPDATE `kolhoz_user` SET `read_obyv` = '1' WHERE `id` = '$ku[id]'");
}
echo '<div class="content block">'.($row['name']!=NULL?'<font color="red"><b>'.hsc($row['name']).'...</b></font><br/>':null).'';
echo hsc($row['opis']).'<br/>';
echo "Админ: ";
echo '<b>'.on_k($row['id_user']).' <a href="?user=$row[id_user]">'.nc($row['id_user']).'</a></b></div>';
}
include_once 'inc/foot.php';
?>
