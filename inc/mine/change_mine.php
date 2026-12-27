<?php 
if(isset($_GET['mymine']) && isset($_GET['change_mine']))
{
echo '<div class="event"><h1>Добыть..</h1></div>';
echo "<div class='content'>";
echo "<div class='blockings'>";
if (isset($_GET['select']) && (int)$_GET['select']>0) {
    $uid=(int)$ku['id']; $choice=(int)$_GET['select']; $token=$_GET['once'] ?? null;
    $selected=db_tx(function () use ($uid,$choice,$token) {
        $user=db_row('SELECT `level` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$uid]);
        if (!$user || (int)$user['level']<9) return false;
        if (!action_token_consume_tx($uid, 'mine_choice', $token)) return false;
        $plant=db_row('SELECT `id` FROM `kolhoz_quarry` WHERE `id` = ? AND `level` <= ? FOR SHARE',[$choice,(int)$user['level']]);
        if (!$plant) return false;
        if (db_exec('UPDATE `kolhoz_user` SET `last_mine` = ? WHERE `id` = ?',[$choice,$uid])<0 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось выбрать сырьё');
        return true;
    });
    if (http_response_code() === 409) exit;
    if ($selected) { header('Location:?mymine&'.passgen()); exit; }
}
$k_post = db_result(db_query("SELECT COUNT(*) FROM `kolhoz_quarry`"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$choiceToken=action_token_issue((int)$ku['id'], 'mine_choice');
$q=db_query("SELECT * FROM `kolhoz_quarry` ORDER BY `level` ASC LIMIT $start, $set[p_str]");
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='images/mine/$post[image].png' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "".($ku['level']>=$post['level']?"<a href='?mymine&change_mine&select=$post[id]&once=$choiceToken".csrf_q()."'>":null)."<span>".hsc($post['name'])."</span>".($ku['level']>=$post['level']?"</a>":null)." <span class='minor'>, ".($ku['level']>=$post['level']?"цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[cena]</span></span>":"доступно с $post[level] уровня</span>")."</div><div class='small minor'><img width='16' height='16' src='images/icons/time.png' alt='o'>
<span class='title'>".time_left($post['time'])."</span><br> <img width='16' height='16' src='images/icons/money.png' alt='o'> <span>$post[money]</span> <img width='16' height='16' src='images/icons/experience.png' alt='o'> <span>$post[rating]</span> </div></li>";
}
echo "</ul>";
if ($k_page>1)str("?mymine&change_mine&",$k_page,$page); // Вывод страниц
echo "</div>";
include_once 'inc/foot.php';
}
?>