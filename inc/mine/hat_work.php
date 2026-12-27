<?php
require_once 'inc/lib/experience.php';
require_once 'inc/lib/sale_decimal.php';
if (isset($_GET['mymine'], $_GET['hat_work']) && (int)$_GET['hat_work']>0)
{
$uid=(int)$ku['id']; $mineId=(int)$_GET['hat_work'];
if (isset($_GET['select'])) {
    $choice=(int)$_GET['select']; $token=$_GET['once'] ?? null;
    $effects=array_intersect_key(get_defined_vars(), array_flip(['sc_act','vtr_act','drakon_act','school_act','lib_act','acva_act','mine_act','mine_act_skid','shmel_act','dexp','dexp5']));
    $order=isset($mc, $gos['id_plant2']) && (int)$gos['id_plant2']===$choice && ($gos['type'] ?? '')==='rating';
    $short='0'; $earned='0';
    $worked=db_tx(function () use ($uid,$mineId,$choice,$token,$time,$effects,$order,&$short,&$earned) {
        $user=db_row('SELECT `level` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$uid]);
        if (!$user || !action_token_consume_tx($uid,'mine_work_single',$token)) return false;
        if ((int)$user['level']<9) return false;
        $mine=db_row('SELECT `id` FROM `kolhoz_mine` WHERE `id` = ? AND `id_user` = ? AND `id_plant2` = 0 AND `bomb` = 1 FOR UPDATE',[$mineId,$uid]);
        if (!$mine) return false;
        $plant=db_row('SELECT `id`,`level`,`cena`,`rating`,`time_soil2`,`time` FROM `kolhoz_quarry` WHERE `id` = ? FOR SHARE',[$choice]);
        if (!$plant || (int)$plant['level']>(int)$user['level']) return false;
        $discount=(float)($effects['mine_act_skid'] ?? 0);
        if ($discount<0 || $discount>100) throw new \RuntimeException('Недопустимая скидка добычи');
        $price=sale_floor_ratio((string)$plant['cena'],(string)(100-$discount),'100');
        if ($price!=='0' && !wallet_spend($uid,'money',$price)) {
            $short=(string)db_val('SELECT GREATEST(0, CAST(? AS DECIMAL(65,6)) - `money`) FROM `kolhoz_user` WHERE `id` = ?',[$price,$uid]);
            return false;
        }
        $earned=experience_universal((string)$plant['rating'],$effects,isset($effects['dexp']),[
            isset($effects['acva_act']) ? 500 : 0,
            experience_multiply($effects['mine_act'] ?? 0,isset($effects['shmel_act']) ? 2 : 1),
        ]);
        if (isset($effects['dexp5'])) $earned=experience_multiply($earned,5);
        if ($order) $earned=experience_multiply($earned,2);
        if (db_exec('UPDATE `kolhoz_mine` SET `id_plant2` = ?, `time_soil2` = ?, `time_water2` = ?, `soil2` = 0, `time` = ? WHERE `id` = ? AND `id_user` = ? AND `id_plant2` = 0 AND `bomb` = 1', [(int)$plant['id'],$time+$plant['time_soil2'],$time+120,$time+$plant['time'],$mineId,$uid]) !== 1) throw new \RuntimeException('Не удалось запустить добычу');
        if ($earned!=='0') wallet_adjust($uid,'rating',$earned);
        if (db_exec('UPDATE `kolhoz_user` SET `last_mine` = ? WHERE `id` = ?',[(int)$plant['id'],$uid]) < 0) throw new \RuntimeException('Не удалось сохранить выбор добычи');
        update_mc($earned);
        return true;
    });
    if (http_response_code()===409) exit;
    if ($worked) $_SESSION['rating']=$earned;
    elseif ($short!=='0') $_SESSION['no_money_exact']=$short;
    header('Location:?mymine&'.passgen()); exit;
}
$polka2=db_row('SELECT `id` FROM `kolhoz_mine` WHERE `id` = ? AND `id_user` = ? AND `id_plant2` = 0 AND `bomb` = 1',[$mineId,$uid]);
if (!$polka2) { http_response_code(404); return; }
echo '<div class="event"><h1>Что можно добыть...</h1></div>';
echo "<div class='content'>";
$mineWorkToken=action_token_issue($uid,'mine_work_single');
$k_post = db_result(db_query("SELECT COUNT(*) FROM `kolhoz_quarry`"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_query("SELECT * FROM `kolhoz_quarry` ORDER BY `level` ASC LIMIT $start, $set[p_str]");
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<div class='blockings'>";

echo "<img width='48' height='48' src='images/mine/$post[image].png' alt='o' class='portrait'>";
echo "<br><br><br><div class='small'>";
echo "".($ku['level']>=$post['level']?"<a href='?mymine&hat_work=$polka2[id]&select=$post[id]&once=$mineWorkToken".csrf_q()."'>":null)."<span>".hsc($post['name'])."</span>".($ku['level']>=$post['level']?"</a>":null)." <span class='minor'> ".($ku['level']>=$post['level']?"цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[cena]</span></span>":"доступно с $post[level] уровня</span>")."</div><div class='small minor'>
<img width='16' height='16' src='images/icons/times.png' alt='o'> Время добычи: <span class='title'>".time_left($post['time'])."</span>
<br><img width='16' height='16' src='images/icons/moneyplus.png' alt='o'> Доход: <img width='16' height='16' src='images/icons/money.png' alt='o'> <span class='title'>$post[money]</span>
<br><img width='16' height='16' src='images/icons/experience.png' alt='o'> Опыт: <img width='16' height='16' src='images/icons/experience.png' alt='o'> <span class='title'>$post[rating]</span>
<br>Количество: <span class='title'>$post[count]</span> <span></span></div></div></li>";
}
echo "</ul>";
if ($k_page>1)str("?mymine&hat_work=$polka2[id]&",$k_page,$page); // Вывод страниц
echo "</div>";
include_once 'inc/foot.php';
}
?>