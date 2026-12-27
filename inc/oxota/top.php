<?php



$k_post=db_result(db_query("SELECT COUNT(*) `ids` FROM `oxota` WHERE `zvereu_ubito` > '0'"),0);
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
if ($k_post==0)
{
echo "  <div class='block'>\n";
echo "Нет результатов\n";
echo "  </div>\n";
}
$q=db_query("SELECT `ids`, `zvereu_ubito` FROM `oxota` WHERE `zvereu_ubito` > '0' ORDER BY `zvereu_ubito` DESC LIMIT $start, $set[p_str]");
while ($post = db_fetch_assoc($q))
{
$ank=db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$post[ids]' LIMIT 1"));






echo "  <div class='block'>\n";
if ($ank) {
    echo on_k($ank['id'])."<a href='?user=$ank[id]'>".hsc($ank['nick'])."</a>\n";
} else {
    echo "Удалённый игрок ";
}

echo "Убил: <b>".$post['zvereu_ubito']."</b> зверей.<br/>";
echo "  </div>\n";
}

echo "<div class='block'>";  if ($k_page>1)str("?ohota_top&",$k_page,$page); echo "</div>";
echo "<div class='block'><a href='?ohota_index'>Назад</a></div>";
include_once 'inc/foot.php';
?>