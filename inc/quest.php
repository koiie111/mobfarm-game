<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id'], $ku['level']) || (int)$ku['id'] < 1) { http_response_code(403); return; }
require_once __DIR__ . '/lib/catalog_image.php';
require_once __DIR__ . '/lib/action_token.php';
require_once __DIR__ . '/lib/quest_reward.php';
if(isset($_GET['add']) || isset($_GET['gotovo']) || isset($_GET['gotovo_all']) || isset($_GET['sort']))csrf_check();
$questRewardRequested = isset($_GET['gotovo']) || isset($_GET['gotovo_all']);
if ($questRewardRequested) {
    if ((isset($_GET['gotovo']) && isset($_GET['gotovo_all'])) || isset($_GET['add']) || isset($_GET['sort'])) {
        http_response_code(400);
        exit;
    }
    $questPlantRaw = $_GET['quest_plant'] ?? null;
    if (!is_string($questPlantRaw) || !preg_match('/\A[1-9][0-9]*\z/D', $questPlantRaw)
        || filter_var($questPlantRaw, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) === false) {
        http_response_code(400);
        exit;
    }
    $questPlantId = (int)$questPlantRaw;
    $questClaimed = quest_reward((int)$ku['id'], $questPlantId, isset($_GET['gotovo_all']), $_GET['once'] ?? null);
    if ($questClaimed) { header('Location:?quest'); exit; }
    if (http_response_code() === 409) exit;
}
$questPageToken = (int)($ku['last_zadanie'] ?? 0) > 0 ? action_token_issue((int)$ku['id'], 'quest_reward:'.(int)$ku['last_zadanie']) : '';
if(isset($_GET['add']) && intval($_GET['add'])!=NULL && db_result(db_query("SELECT COUNT(*) FROM `zadaniy` WHERE `id` = ? AND (`level` = '$ku[level]' OR `level` > '".($ku['level']-4)."')", [intval($_GET['add'])]),0)!=0)
{
$plant=db_fetch_array(db_query("SELECT * FROM `zadaniy` WHERE `id` = ?", [intval($_GET['add'])]));

db_query("UPDATE `kolhoz_user` SET `last_zadanie` = '$plant[id_plant]' WHERE `id` = '$ku[id]'");



header("Location:?quest"); exit;
}
if((int)($ku['last_zadanie'] ?? 0)!==0)
{
echo "<div><h3>Текущее задание</h3></div><div class='block'>";

$qq=db_query("SELECT * FROM `zadaniy`  WHERE `id_plant` = '$ku[last_zadanie]'");
echo "<ul>";
while($zadanie=db_fetch_array($qq))
{
$nada=db_fetch_array(db_query("SELECT * FROM `kolhoz_warehouse` WHERE `id_user` = '$ku[id]' AND `id_plant` = '$zadanie[id_plant]' AND `shop` != '1'")) ?: ['count' => 0];
$post=db_fetch_array(db_query("SELECT * FROM `kolhoz_plant` WHERE `id` = '$zadanie[id_plant]'"));
$umnoj=$nada['count']/$zadanie['count'];
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='".hsc(catalog_image('plants', $zadanie['id_plant']))."' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "<span>".hsc($post['name'])."</span><br><span class='title'>".($nada['count']==NULL?"0":"$nada[count]")."/$zadanie[count]</span><br>".($nada['count']>=$zadanie['count']?"".($nada['count']>=$zadanie['count']*2?"<img width='16' height='16' src='images/icons/harvest.png' alt='o'> <a href='?quest&gotovo_all&quest_plant=".(int)$ku['last_zadanie']."&once=$questPageToken".csrf_q()."'>Получить максимальную награду</a> <span class='title'>(<img width='16' height='16' src='images/icons/ruby.png' alt='o'> ".number_format($zadanie['priz']*$umnoj).")</span>":"<img width='16' height='16' src='images/icons/harvest.png' alt='o'> <a href='?quest&gotovo&quest_plant=".(int)$ku['last_zadanie']."&once=$questPageToken".csrf_q()."'>Получить награду</a> <span class='title'>(<img width='16' height='16' src='images/icons/ruby.png' alt='o'> $zadanie[priz])</span>")."":"<span class='minor'>Прибыль:</span> <img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$zadanie[priz]</span>")."</div></li>";
}
echo "<br><span class='minor'>Купленные растения не учитываются! При наличии растения в амбаре и докупке его оно также перестает учитываться! Чтобы растения засчитывались продайте его из амбара и собирайте снова!</span></div>";

}
if(isset($_GET['sort']) && $_GET['sort']<2)
{
db_query("UPDATE kolhoz_user SET zad_set = ? WHERE id = '$ku[id]'", [intval($_GET['sort'])]);
header("Location:?quest"); exit;
}
echo "<div><h3>Задания</h3></div>";
echo '<li class="block">
<label>
<select onchange="location.href=this.value">
  <option>Сортировка</option>
  <option value="?quest&sort=0'.csrf_q().'">Все задания</option>
  <option value="?quest&sort=1'.csrf_q().'">Доступные задания</option>
</select>
</label>
</li>';
$k_post = db_result(db_query("SELECT COUNT(*) FROM `zadaniy` WHERE `id_plant` != '$ku[last_zadanie]'".($ku['zad_set']!=0?" AND (`level` > '".($ku['level']-4)."' AND `level` < '".($ku['level']+1)."')":null).""),0);
if ($k_post==0)
{
echo "<div class='block'>Список пуст...</div>";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];

$q=db_query("SELECT * FROM `zadaniy` WHERE `id_plant` != '$ku[last_zadanie]'".($ku['zad_set']!=0?" AND (`level` > '".($ku['level']-4)."' AND `level` < '".($ku['level']+1)."')":null)." ORDER BY `level` ASC LIMIT $start, $set[p_str]");
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<div class='block'>";
$plant=db_fetch_array(db_query("SELECT * FROM `kolhoz_plant` WHERE `id` = '$post[id_plant]'"));
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='".hsc(catalog_image('plants', $plant['id']))."' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "".($ku['level']>=$plant['level'] && $plant['level']>$ku['level']-4?"<a href='?quest&add=$post[id]".csrf_q()."'>":null)."<span>".hsc($plant['name'])."</span>".($ku['level']>=$plant['level']?"</a>":null)."<br><span class='minor'>Нужно собрать: <img width='16' height='16' src='images/icons/harvest.png' alt='o'> <span class='title'>$post[count]</span><br>Прибыль: <img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$post[priz]</span></span></div></li>";
echo "</div>";
}
echo "</ul>";
if ($k_page>1)str("?quest&",$k_page,$page); // Вывод страниц

include_once 'inc/foot.php';
?>