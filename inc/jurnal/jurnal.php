<?php
if(isset($_GET['clean']))
{
csrf_check();
db_query("DELETE FROM `jurnal` WHERE `id_user` = '$ku[id]'");
$_SESSION['msg']="Очищено";
header("Location: ?jurnal"); exit;
}
$jurnal = db_result(db_query("SELECT COUNT(*) FROM `jurnal` WHERE `id_user` = '$ku[id]' AND `read` = '0'"),0);
if($jurnal>=1)
{
db_query("UPDATE `jurnal` SET `read` = '1' WHERE `id_user` = '$ku[id]'");
}
echo "<div class='event'><h1>Журнал</h1></div>";
$k_post = db_result(db_query("SELECT COUNT(*) FROM `jurnal` WHERE `id_user` = '$ku[id]'"),0);
if($k_post==0)
{
echo "<div class='content block'>Журнал пуст...</div>";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_query("SELECT * FROM `jurnal` WHERE `id_user` = '$ku[id]' ORDER BY `time` DESC LIMIT $start, $set[p_str]");
while($post=db_fetch_array($q))
{
echo"<div class='content block'>";

echo"<a href='?user=".$post['id_kont']."'>".on_k($post['id_kont'])." ".nc($post['id_kont'])."</a>";
$gde = strtr($post['gde'] ?? '', array('chat'=>'в чате', 'forum'=>'на форуме', 'dk'=>'в доме культуры', 'selsovet'=>'в сельсовете'));
echo vremja($post['time']);
$type = strtr($post['type'] ?? '', array('otvet'=>'ответил(а) на','quote'=>'процитировал(а)'));
echo" $type Ваше сообщение $gde";
if($post['gde']=='dk'){
echo"<a href='?collective=$mc[id]&club=$post[gde_id]'> >>></a>";
}
elseif($post['gde']=='chat'){
echo"<a href='?chat=$post[gde_id]&go'> >>></a>";
}
elseif($post['gde']=='forum'){
echo"<a href='?forum=$post[gde_id]&page=end'> >>></a>";
}
elseif($post['gde']=='selsovet'){

echo"<a href='?collective=$mc[id]&selsovet'> >>></a>";
}


echo"</div>";
}
if($k_post>0)
{
echo"<a href='?jurnal&clean".csrf_q()."'><div class='content block'>Очистить журнал</div></a>";
}
include_once"inc/foot.php";
?>