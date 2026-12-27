<?php
declare(strict_types=1);
require_once __DIR__.'/plant_choice.php';
require_once __DIR__.'/pond_initialization.php';
require_once __DIR__.'/bed_catalog_page.php';

/** Выбор материала на ферме, в погребе и в пруду.
 * @param array<string,mixed> $cfg
 * @param array<string,mixed> $ku
 * @param array<string,mixed> $set
 */
function bed_plant_choice(array $cfg, array $ku, array $set): void
{
    $route=$cfg['route'];
    $action='change_plant'.$cfg['suffix'];
    if (!isset($_GET[$route], $_GET[$action])) return;
    if (isset($_GET['select']) || isset($_GET['once'])) {
        csrf_check();
        $uid=(int)$ku['id']; $selected=(int)($_GET['select'] ?? 0); $token=$_GET['once'] ?? null;
        if (!$cfg['pond']) {
            plant_choose($uid, $cfg['cellar'], $selected, $token);
        } else {
            db_tx(static function () use ($uid, $selected, $token): bool {
                $user=db_row('SELECT `level` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
                if (!$user || !action_token_consume_tx($uid,'pond_plant_change',$token)) return false;
                if ((int)$user['level']<30 || !db_row('SELECT `id` FROM `kolhoz_fish` WHERE `id` = ? AND `level` <= ? FOR SHARE', [$selected,(int)$user['level']])) return false;
                pond_fill_initial_locked($uid);
                if (db_exec('UPDATE `kolhoz_user` SET `last_plant_f` = ? WHERE `id` = ?', [$selected,$uid])<0 || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось выбрать мальков');
                return true;
            });
        }
        if (http_response_code()===409) return;
        header('Location:?'.$route.'&'.passgen());
        exit;
    }
    if ($cfg['pond']) {
        echo '<div class="event"><h1>Магазин мальков</h1></div>';
        echo "<div class='content'><div class='content block'>";
    } else {
        echo $cfg['cellar'] ? '<div class="event"><h1>Рецепты</h1></div>' : '<div class="event"><h1>Магазин семян</h1></div>';
        echo "<div class='content'>";
        echo "<div class='content block'>";
    }
    [$q,$k_page,$page]=bed_catalog_page($cfg,$set);
    if ($cfg['name']==='ground') {
        // Порядок колонок лаборатории сохраняет прежний расчёт страницы выбора.
        $plantLabExperience=array_values(db_row("SELECT * FROM `kolhoz_lab_o` WHERE `id_user` = ?", [(int)$ku['id']]) ?? []);
        $plantLabTime=array_values(db_row("SELECT * FROM `kolhoz_lab_t` WHERE `id_user` = ?", [(int)$ku['id']]) ?? []);
    }
    $plantChoiceToken=action_token_issue((int)$ku['id'], $cfg['prefix'].'_plant_change');
    echo "<ul>";
    if ($cfg['name']==='ground') {
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='images/plants/$post[id].png' alt='o' class='portrait'>";
echo "<div class='small'>";
$id=$post['id']-4;
$plantExperienceBonus=is_numeric($plantLabExperience[$id] ?? null) ? (float)$plantLabExperience[$id] : 0;
$plantTimeBonus=is_numeric($plantLabTime[$id] ?? null) ? (float)$plantLabTime[$id] : 0;
echo "".($ku['level']>=$post['level']?"<a href='?myfarm&change_plant&select=$post[id]".csrf_q()."&once=$plantChoiceToken'>":null)."<span>".hsc($post['name'])."</span>".($ku['level']>=$post['level']?"</a>":null)." <span class='minor'>, ".($ku['level']>=$post['level']?"цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[cena]</span></span>":"доступно с $post[level] уровня</span>")."</div><div class='small minor'> Время созревания:
<span class='title'>".(time_left($post['time']-($post['time']/100)*$plantTimeBonus))."</span>, Время до удобрения: <span class='title'>".time_left($post['time_soil'])."</span><br>Доход: <img width='16' height='16' src='images/icons/money.png' alt='o'> <span>".$post['money']."</span>, Опыт: <img width='16' height='16' src='images/icons/experience.png' alt='o'> <span>".(floor(($post['rating']/100)*$plantExperienceBonus*5+($post['rating'])))."  </span>, Урожай: <span>$post[count]</span> <span>шт.</span></div></li>";
}
    }
    elseif ($cfg['cellar']) {
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='".hsc(catalog_image('recipes', $post['id']))."' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "".($ku['level']>=$post['level']?"<a href='?mycellar&change_plant2&select=$post[id]".csrf_q()."&once=$plantChoiceToken"."'>":null)."<span>".hsc($post['name'])."</span>".($ku['level']>=$post['level']?"</a>":null)." <span class='minor'>, ".($ku['level']>=$post['level']?"цена: </span><span><img width='16' height='16' src='images/icons/ruby.png' alt='o'><span class='title'>$post[cena]</span></span>":"доступно с $post[level] уровня</span>")."</div><div class='small minor'> Время готовки:
<span class='title'>".time_left($post['time'])."</span><br>Доход: <img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span>$post[rubies]</span>, Опыт: <img width='16' height='16' src='images/icons/experience.png' alt='o'> <span>$post[rating]</span>, Количество: <span>$post[count]</span> <span>банка</span></div></li>";
}
    }
    else {
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='".hsc(catalog_image('fish', $post['id']))."' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "".($ku['level']>=$post['level']?"<a href='?f_myfarm&change_plant&select=$post[id]".csrf_q()."&once=$plantChoiceToken'>":null)."<span>".hsc($post['name'])."</span>".($ku['level']>=$post['level']?"</a>":null)." <span class='minor'>, ".($ku['level']>=$post['level']?"цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[cena]</span></span>":"доступно с $post[level] уровня</span>")."</div><div class='small minor'> Время роста:
<span class='title'>".time_left($post['time'])."</span>, Время до подкормки: <span class='title'>".time_left($post['time_soil'])."</span><br>Доход: <img width='16' height='16' src='images/icons/money.png' alt='o'> <span>$post[money]</span>, Опыт: <img width='16' height='16' src='images/icons/experience.png' alt='o'> <span>$post[rating]</span>, Прирост: <span>$post[count]</span> <span>кг.</span></div></li>";
}
    }
    echo "</ul>";
    if ($k_page>1) str('?'.$route.'&'.$action.'&',(int)$k_page,(int)$page);
    if (!$cfg['pond']) echo "</div>";
    include_once 'inc/foot.php';
}
