<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/manual_food_request.php';
require_once 'inc/lib/manual_tree_food.php';
if (isset($_GET['mytreefarm'],$_GET['food']) && (isset($_GET['select']) || isset($_GET['once']))) {
    csrf_check();
    $foodUserId=(int)$ku['id']; $foodGround=(int)$_GET['food']; $foodStock=(int)($_GET['select'] ?? 0);
    $effects=get_defined_vars();
    $result=manual_food_request($foodUserId,'tree_food_'.$foodGround,$_GET['once'] ?? null,
        static function () use ($foodUserId,$foodGround,$foodStock,$time,$effects): array {
            $fed=false;
            [$earned,$short]=manual_tree_food($foodUserId,$foodGround,$foodStock,$time,$effects,$fed);
            return [$earned,$short,$fed];
        });
    if ($result===false) return;
    [$earned,$short]=$result;
    if (!$short) $_SESSION['rating']=$earned;
    else $_SESSION['err']=1;
    header('Location:?mytreefarm&'.passgen());
    exit;
}
if(isset($_GET['mytreefarm']) && isset($_GET['food']) && intval($_GET['food'])!=NULL && (int)db_val("SELECT COUNT(*) FROM `kolhoz_treeground` WHERE `id` = ? AND `id_user` = ? AND `id_pet` != '0'", [intval($_GET['food']), $ku['id']])!=0)
{
$foodUserId = (int)$ku['id'];
$petground=db_row("SELECT * FROM `kolhoz_treeground` WHERE `id` = ? AND `id_user` = ?", [intval($_GET['food']), $ku['id']]) or die('Ошибка БД');
$pet=db_fetch_array(db_querll("SELECT * FROM `kolhoz_tree` WHERE `id` = '$petground[id_pet]'"));
$max_time=$time+$petground['level']*(3600*4);
$mezh_time=$max_time-$petground['time'];
$nt=4*3600;
if($mezh_time>=$nt)
{
echo "<div class='event'><h1>Амбар</h1></div>";
echo "<div class='content'><div class='content block'><ul>";
$foodOnce = action_token_issue($foodUserId, 'tree_food_' . (int)$petground['id']);
$q=db_querll("SELECT * FROM `kolhoz_warehouse` WHERE `id_user` = '$ku[id]' AND `arena` = '0'");
while($post=db_fetch_array($q))
{
$plant=db_fetch_array(db_querll("SELECT * FROM `kolhoz_plant` WHERE `id` = '$post[id_plant]'"));
echo "<li><img width='16' height='16' src='images/icons/plate.png' alt='o'> <a href='?mytreefarm&food=$petground[id]&select=$post[id]".csrf_q()."&once=$foodOnce'>Удобрить</a> <span class='title'>".hsc($plant['name'] ?? 'Неизвестное растение')."</span> (<span>$post[count]</span> шт.)</li>";
}
echo "</ul></div>";
include_once 'inc/foot.php';
}
}
?>