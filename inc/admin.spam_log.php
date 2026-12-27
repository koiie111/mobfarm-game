<?php 
require_admin();
if (isset($_GET['del'], $_GET['ok'])) csrf_check();
if (isset($_GET['white'])) csrf_check();

if(isset($_GET['white']) && intval($_GET['white'])!=NULL && ($edit=db_row("SELECT * FROM `spam_list` WHERE `id` = ?", [intval($_GET['white'])])))
{
$user=db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '".($edit['id_user'])."'"));
db_query("UPDATE `spam_list` SET `read`='1' WHERE `id`='".$edit['id']."' LIMIT 1");
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Просмотр</h1></div>";
echo '<div class="content"><div class="block">';
echo "Забанен: ".vremja($edit['time']).""; 
echo"   ".($edit['type']==0?"<font color='
red'><b>(Анти-мат)</b></font>":null)."".($edit['type']==1?"<font color='red'><b>(Анти-реклама)</b></font>":null)." </br>";
if($edit['ban']==1){echo "Забанен на: ".time_left($edit['ban_time'])."<br/>\n";}
if($edit['ban']==2){echo "Забанен навсегда<br/>\n";}
if($edit['ban']==0){echo "Не забанен<br/>\n";}
echo "Ник фермера: ".($user['nick'])."<br/>\n";

echo "Сообщение: ".($edit['msg'])."<br/>\n";
echo "Сообщение нарушение: ".($edit['msg_ban'])."<br/>\n";
echo "Добавлено спам ур.: ".($edit['spam_level'])."<br/>\n";
echo "Спам уровень.: ".($edit['spam_level_max'])."<br/>\n";
echo"Наказание: ".($edit['ban']==2?"<font color='red'><b>Изгнание</b></font>":null)." ".($edit['ban']==1?"<font color='red'><b>Обет молчания : ".time_left($edit['ban_time'])."</b></font>":null)."".($edit['ban']==0?"<font color='red'><b>Наказания нет</b></font>":null)."</br>";






echo "<div><br/>&raquo; <a href='?admin=$admin&del=$edit[id]'>Удалить</a></div>";
echo "</div>";
include_once 'inc/foot.php';
exit;
}



if(isset($_GET['del']) && intval($_GET['del'])!=NULL && ($del=db_row("SELECT * FROM `spam_list` WHERE `id` = ?", [intval($_GET['del'])])))
{
if(isset($_GET['ok']))
{
db_query("DELETE FROM `spam_list` WHERE `id` = '$del[id]'");
header("Location:?admin=$admin"); exit;
}
podtv("?admin=$admin&del=$del[id]&ok".csrf_q(),"?admin=$admin");
include_once 'inc/foot.php';
}

echo "<div class='event'><h1><a href='?admin=list'>Админка</a> / $admin_name</h1></div>";
echo '<div class="content"><div class="block">';


$k_post = db_result(db_query("SELECT COUNT(*) FROM `spam_list`"),0);
if ($k_post==0){
echo "Список нарушений пустой";}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_query("SELECT * FROM `spam_list` ORDER BY `id` DESC LIMIT $start, $set[p_str]");
echo "<ul>";
while($post=db_fetch_array($q))
{
$user=db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '".($post['id_user'])."'"));
echo "<li style='padding-bottom:8px'>";
echo "<div> id: <span><a href='?admin=$admin&white=$post[id]".csrf_q()."'>".hsc($post['id'])."</a></span> <span> ник фермера: ".hsc($user['nick'])."</span> <span> (".vremja($post['time']).")</span> ".($post['read']==0?"<font color='red'><b>не прочитано</b></font>":null)." </li>";
}
if ($k_page>1)str("?admin=$admin&",$k_page,$page); // Вывод страниц
echo "</ul></div>";
include_once 'inc/foot.php';
?>