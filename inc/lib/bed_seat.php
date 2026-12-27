<?php
declare(strict_types=1);
require_once __DIR__.'/manual_seat.php';
require_once __DIR__.'/action_token.php';
require_once __DIR__.'/sale_decimal.php';
require_once __DIR__.'/experience.php';
require_once __DIR__.'/cellar_initialization.php';
require_once __DIR__.'/pond_initialization.php';
require_once __DIR__.'/bed_catalog_page.php';

/** Опыт посадки по снимку техники и лаборатории.
 * @param array<string,mixed> $plant
 * @param array<string,mixed> $cfg
 * @param array<mixed> $ku
 * @param array<string,mixed> $effects
 */
function bed_seat_rating(array $plant, array $cfg, array $ku, array $effects, mixed $lab): string
{
    $seeder=$cfg['pond'] ? 'seeder_f_act' : ($cfg['cellar'] ? 'seeder2_act' : 'seeder_act');
    $bonus=$cfg['pond']
        ? experience_multiply($effects[$seeder] ?? 0, isset($effects['shmel_act']) ? 2 : 1)
        : (float)($effects[$seeder] ?? 0) * (isset($effects['shmel_act']) ? 2 : 1);
    $bonuses=[];
    if (!$cfg['pond'] && !$cfg['cellar'] && $lab !== null) {
        $bonuses[]=experience_multiply($lab,5);
        $bonuses[]=isset($effects['opyt1_act']) ? (float)($ku['opyt1'] ?? 0) : 0;
    }
    array_push($bonuses,
        isset($effects['sc_act']) ? 100 : 0,
        isset($effects['vtr_act']) ? 300 : 0,
        isset($effects['drakon_act']) ? 300 : 0,
        $bonus,
        isset($effects['school_act']) ? 100 : 0,
        isset($effects['lib_act']) ? 50 : 0
    );
    return experience_compose_exact((string)$plant['rating'], $bonuses, isset($effects['dexp']));
}

/**
 * @param array<string,mixed> $cfg
 * @param array<mixed> $ku
 * @param array<string,mixed> $set
 * @param array<string,mixed> $effects
 * @param array<string,mixed>|null $gos
 */
function bed_seat(array $cfg, array &$ku, int $time, array $set, array $effects, ?array $gos, bool $mc, bool $all): void
{
    if ($all) {
        if ($cfg['name']==='ground') bed_seat_all_ground($cfg,$ku,$time,$set,$effects,$gos,$mc);
        elseif ($cfg['cellar']) bed_seat_all_cellar($cfg,$ku,$time,$set,$effects,$gos,$mc);
        else bed_seat_all_pond($cfg,$ku,$time,$set,$effects,$gos,$mc);
    } else {
        if ($cfg['name']==='ground') bed_seat_ground($cfg,$ku,$time,$set,$effects,$gos,$mc);
        elseif ($cfg['cellar']) bed_seat_cellar($cfg,$ku,$time,$set,$effects,$gos,$mc);
        else bed_seat_pond($cfg,$ku,$time,$set,$effects,$gos,$mc);
    }
}

/**
 * @param array<string,mixed> $cfg
 * @param array<mixed> $ku
 * @param array<string,mixed> $set
 * @param array<string,mixed> $effects
 * @param array<string,mixed>|null $gos
 */
function bed_seat_ground(array $cfg, array &$ku, int $time, array $set, array $effects, ?array $gos, bool $mc): void
{
if(isset($_GET['myfarm']) && isset($_GET['seat']) && intval($_GET['seat'])!=NULL && (isset($_GET['once']) || (int)db_val("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id` = ? AND `id_user` = ? AND `id_plant` = '0' AND `cultivator` = '1'", [intval($_GET['seat']), $ku['id']])!=0))
{
echo '<div class="event"><h1>Магазин семян</h1></div>';
echo "<div class='content'>";
echo "<div class='content block'>";
$ground=db_row("SELECT * FROM `kolhoz_ground` WHERE `id` = ? AND `id_user` = ?", [intval($_GET['seat']), $ku['id']]);
$seatLabExperience=db_row('SELECT * FROM `kolhoz_lab_o` WHERE `id_user` = ?', [(int)$ku['id']]) ?? [];
$seatLabTime=db_row('SELECT * FROM `kolhoz_lab_t` WHERE `id_user` = ?', [(int)$ku['id']]) ?? [];
if(isset($_GET['select']) && intval($_GET['select'])!=NULL && (int)db_val("SELECT COUNT(*) FROM `kolhoz_plant` WHERE `id` = ? AND (`level` = ? OR `level` < ?)", [intval($_GET['select']), $ku['level'], $ku['level']])!=0)
{
csrf_check();
$plant=db_row("SELECT * FROM `kolhoz_plant` WHERE `id` = ?", [intval($_GET['select'])]);
$money=$plant['cena'];
if(isset($effects['seeder_act_skid']))
{
$money=floor($money-(($money/100)*$effects['seeder_act_skid']));
}
$seatExperienceBonus=($seatLabExperience[$plant['id']] ?? '0');
$seatTimeBonus=(float)($seatLabTime[$plant['id']] ?? 0);
$rat=bed_seat_rating($plant, $cfg, $ku, $effects, $seatExperienceBonus);
if(isset($effects['dexp5']))$rat=experience_multiply($rat,5);

if(($mc && isset($gos['id_plant'])) && $gos['id_plant']==$plant['id'] && $gos['type']=='rating')$rat=experience_multiply($rat,2);
$farmSeatOneToken=$_GET['once'] ?? null;
[$worked,$short]=manual_seat((int)$ku['id'], false, (int)$_GET['seat'], $time, $plant, $money, $rat, $plant['time']-($plant['time']/100)*$seatTimeBonus+$time,
    static fn(): bool => action_token_consume_tx((int)$ku['id'], 'farm_seat_single', $farmSeatOneToken));
if (http_response_code() === 409) exit;
if ($worked) $_SESSION['rating']=$rat;
if ($short) $_SESSION['no_money']=$money-$ku['money'];
header("Location:?myfarm&".passgen());
exit;
}
[$q,$k_page,$page]=bed_catalog_page($cfg,$set);
$farmSeatOneSingleSeatToken=action_token_issue((int)$ku['id'], 'farm_seat_single');
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='images/plants/$post[id].png' alt='o' class='portrait'>";
echo "<div class='small'>";
$seatExperienceBonus=$seatLabExperience[$post['id']] ?? '0';
$seatTimeBonus=(float)($seatLabTime[$post['id']] ?? 0);
echo "".($ku['level']>=$post['level']?"<a href='?myfarm&seat=$ground[id]&select=$post[id]".csrf_q()."&once=$farmSeatOneSingleSeatToken'>":null)."<span>".hsc($post['name'])."</span>".($ku['level']>=$post['level']?"</a>":null)." <span class='minor'>, ".($ku['level']>=$post['level']?"цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[cena]</span></span>":"доступно с $post[level] уровня</span>")."</div><div class='small minor'> Время созревания: <span class='title'>".(time_left($post['time']-($post['time']/100)*$seatTimeBonus))."</span>, Время до удобрения: <span class='title'>".time_left($post['time_soil'])."</span><br>Доход: <img width='16' height='16' src='images/icons/money.png' alt='o'> <span>".$post['money']."</span>,
Опыт: <img width='16' height='16' src='images/icons/experience.png' alt='o'> <span>".experience_floor(experience_compose_exact((string)$post['rating'], [experience_multiply($seatExperienceBonus,5)], false))."</span>,
Урожай: <span>$post[count]</span> <span>шт.</span></div></li>";
}
echo "</ul>";
if ($k_page>1)str("?myfarm&seat=$ground[id]&",(int)$k_page,(int)$page); // Вывод страниц
echo "</div>";
include_once 'inc/foot.php';
}
}

/**
 * @param array<string,mixed> $cfg
 * @param array<mixed> $ku
 * @param array<string,mixed> $set
 * @param array<string,mixed> $effects
 * @param array<string,mixed>|null $gos
 */
function bed_seat_cellar(array $cfg, array &$ku, int $time, array $set, array $effects, ?array $gos, bool $mc): void
{
if(isset($_GET['mycellar']) && isset($_GET['seat2']) && intval($_GET['seat2'])!=NULL && (isset($_GET['once']) || (int)db_val("SELECT COUNT(*) FROM `kolhoz_polka2` WHERE `id` = ? AND `id_user` = ? AND `id_plant2` = '0' AND `cultivator2` = '1'", [intval($_GET['seat2']), $ku['id']])!=0))
{
echo '<div class="event"><h1>Магазин семян</h1></div>';
echo "<div class='content'>";
echo "<div class='content block'>";
$polka2=db_row("SELECT * FROM `kolhoz_polka2` WHERE `id` = ? AND `id_user` = ?", [intval($_GET['seat2']), $ku['id']]);
if(isset($_GET['select']) && intval($_GET['select'])!=NULL && (int)db_val("SELECT COUNT(*) FROM `kolhoz_plant2` WHERE `id` = ? AND (`level` = ? OR `level` < ?)", [intval($_GET['select']), $ku['level'], $ku['level']])!=0)
{
csrf_check();
$plant2=db_row("SELECT * FROM `kolhoz_plant2` WHERE `id` = ?", [intval($_GET['select'])]);
$rubies=$plant2['cena'];
if(isset($effects['seeder2_act_skid']))
{
$rubies=floor($rubies-(($rubies/100)*$effects['seeder2_act_skid']));
}
$rat=bed_seat_rating($plant2, $cfg, $ku, $effects, '0');

if(($mc && isset($gos['id_plant2'], $gos['type'])) && $gos['id_plant2']==$plant2['id'] && $gos['type']=='rating')$rat=experience_multiply($rat,2);
$cellarSeatUid=(int)$ku['id']; $cellarSeatToken=$_GET['once'] ?? null;
[$worked,$short]=manual_seat($cellarSeatUid, true, (int)$_GET['seat2'], $time, $plant2, $rubies, $rat, $plant2['time']+$time,
    static function () use ($cellarSeatUid,$cellarSeatToken): bool {
        if (!action_token_consume_tx($cellarSeatUid, 'cellar_seat_single', $cellarSeatToken)) return false;
        cellar_fill_initial_locked($cellarSeatUid);
        return true;
    });
if (http_response_code() === 409) exit;
if ($worked) $_SESSION['rating']=$rat;
if (!$worked) {
    if ($short) $_SESSION['no_rubies']=$rubies-$ku['rubies'];
    echo '<div>'.($short ? 'Недостаточно рубинов.' : 'Посадка недоступна.')." <a href='?mycellar'>В погреб</a></div>";
    include_once 'inc/foot.php';
    exit;
}
header("Location:?mycellar&".passgen());
exit;
}
[$q,$k_page,$page]=bed_catalog_page($cfg,$set);
$cellarSeatOneSingleSeatToken=action_token_issue((int)$ku['id'], 'cellar_seat_single');
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='".hsc(catalog_image('recipes', $post['id']))."' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "".($ku['level']>=$post['level']?"<a href='?mycellar&seat2=$polka2[id]&select=$post[id]".csrf_q()."&once=$cellarSeatOneSingleSeatToken'>":null)."<span>".hsc($post['name'])."</span>".($ku['level']>=$post['level']?"</a>":null)." <span class='minor'>, ".($ku['level']>=$post['level']?"цена: </span><span><img width='16' height='16' src='images/icons/ruby.png' alt='o'><span class='title'>$post[cena]</span></span>":"доступно с $post[level] уровня</span>")."</div><div class='small minor'> Время готовки: <span class='title'>".time_left($post['time'])."</span><br>Доход: <img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span>$post[rubies]</span>,
Опыт: <img width='16' height='16' src='images/icons/experience.png' alt='o'> <span>$post[rating]</span>,
Готово: <span>$post[count]</span> <span>банка</span></div></li>";
}
echo "</ul>";
if ($k_page>1)str("?mycellar&seat2=$polka2[id]&",(int)$k_page,(int)$page); // Вывод страниц
echo "</div>";
include_once 'inc/foot.php';
}
}

/**
 * @param array<string,mixed> $cfg
 * @param array<mixed> $ku
 * @param array<string,mixed> $set
 * @param array<string,mixed> $effects
 * @param array<string,mixed>|null $gos
 */
function bed_seat_pond(array $cfg, array &$ku, int $time, array $set, array $effects, ?array $gos, bool $mc): void
{
if(isset($_GET['f_myfarm'], $_GET['seat']))
{
$groundId=(int)$_GET['seat'];
if(isset($_GET['select']) || isset($_GET['once']))
{
csrf_check();
$plant=db_row('SELECT * FROM `kolhoz_fish` WHERE `id` = ?', [(int)($_GET['select'] ?? 0)]);
if (!$plant) { http_response_code(404); return; }
$money=$plant['cena'];

if(isset($effects['seeder_f_act_skid']))
{
$money=floor($money-(($money/100)*$effects['seeder_f_act_skid']));
}

$rat=bed_seat_rating($plant, $cfg, $ku, $effects, '0');



$uid=(int)$ku['id']; $once=$_GET['once'] ?? null;
$worked=db_tx(function () use ($uid, $groundId, $plant, $time, $money, $rat, $once) {
    $user=db_row('SELECT `level`, `money` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
    if (!$user || !action_token_consume_tx($uid,'pond_seat_single',$once)) return false;
    if ((int)$user['level'] < 30 || (int)$user['level'] < (int)$plant['level']) return false;
    $current=db_row('SELECT `level`, `cena`, `rating`, `time`, `time_soil` FROM `kolhoz_fish` WHERE `id` = ? FOR SHARE', [(int)$plant['id']]);
    if (!$current) return false;
    foreach (['level','cena','rating','time','time_soil'] as $key) if ((string)$current[$key] !== (string)$plant[$key]) return false;
    if ((int)db_val('SELECT CAST(? AS DECIMAL(65,6)) >= CAST(? AS DECIMAL(65,6))', [$user['money'], $money]) !== 1) return false;
    if (db_val("SELECT `id` FROM `kolhoz_ground_f` WHERE `id` = ? AND `id_user` = ? AND `id_plant` = 0 AND `cultivator` = '1' FOR UPDATE", [$groundId,$uid]) === null) return false;
    if ($money < 0) throw new \RuntimeException('Недопустимая цена посадки');
    if ($money > 0 && !wallet_spend($uid, 'money', (int)$money)) return false;
    $n=db_exec("UPDATE `kolhoz_ground_f` SET `id_plant` = ?, `time_soil` = ?, `time_water` = ?, `soil` = '0', `time` = ? WHERE `id` = ? AND `id_user` = ? AND `id_plant` = 0 AND `cultivator` = '1'", [(int)$plant['id'],$time+$plant['time_soil'],$time+120,$plant['time']+$time,$groundId,$uid]);
    if ($n !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось заселить пруд');
    if ($rat != 0) wallet_adjust($uid, 'rating', $rat);
    if (db_exec('UPDATE `kolhoz_user` SET `last_plant_f` = ? WHERE `id` = ?', [(int)$plant['id'],$uid]) < 0) throw new \RuntimeException('Не удалось сохранить выбор рыбы');
    update_mc($rat);
    return true;
});
if (http_response_code() === 409) return;
if ($worked) $_SESSION['rating']=$rat;
else { wallet_refresh($ku); $_SESSION['no_money']=max(0, $money-$ku['money']); }



header("Location:?f_myfarm&".passgen());
exit;
}
$ground=db_row("SELECT `id` FROM `kolhoz_ground_f` WHERE `id` = ? AND `id_user` = ? AND `id_plant` = 0 AND `cultivator` = '1'", [$groundId,(int)$ku['id']]);
if (!$ground) return;
echo '<div class="event"><h1>Магазин мальков</h1></div>';
echo "<div class='content'><div class='content block'>";
$pondSeatPageToken=action_token_issue((int)$ku['id'],'pond_seat_single');
[$q,$k_page,$page]=bed_catalog_page($cfg,$set);
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='".hsc(catalog_image('fish', $post['id']))."' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "".($ku['level']>=$post['level']?"<a href='?f_myfarm&seat=$ground[id]&select=$post[id]".csrf_q()."&once=$pondSeatPageToken'>":null)."<span>".hsc($post['name'])."</span>".($ku['level']>=$post['level']?"</a>":null)." <span class='minor'>, ".($ku['level']>=$post['level']?"цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[cena]</span></span>":"доступно с $post[level] уровня</span>")."</div><div class='small minor'> Время роста: <span class='title'>".time_left($post['time'])."</span>, Время до подкормки: <span class='title'>".time_left($post['time_soil'])."</span><br>Доход: <img width='16' height='16' src='images/icons/money.png' alt='o'> <span>$post[money]</span>,
Опыт: <img width='16' height='16' src='images/icons/experience.png' alt='o'> <span>$post[rating]</span>,
Улов: <span>$post[count]</span> <span>кг.</span></div></li>";
}
echo "</ul>";
if ($k_page>1)str("?f_myfarm&seat=$ground[id]&",(int)$k_page,(int)$page); // Вывод страниц
include_once 'inc/foot.php';
}
}

/**
 * @param array<string,mixed> $cfg
 * @param array<mixed> $ku
 * @param array<string,mixed> $set
 * @param array<string,mixed> $effects
 * @param array<string,mixed>|null $gos
 */
function bed_seat_all_ground(array $cfg, array &$ku, int $time, array $set, array $effects, ?array $gos, bool $mc): void
{
if(isset($_GET['myfarm']) && isset($_GET['seat_all']) && (isset($_GET['once']) || (db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = ? AND `id_plant` = '0' AND `cultivator` = '1'", [(int)$ku['id']]),0)!=0 && $ku['seeder']>0)))
{
echo '<div class="event"><h1>Лавка семян</h1></div>';
echo "<div class='content'>";
echo "<div class='content block'>";
if(farm_can_plant((int)$ku['last_plant']))
{
csrf_check();
$plant=db_fetch_array(db_querll("SELECT * FROM `kolhoz_plant` WHERE `id` = ?", [(int)$ku['last_plant']]));
if (!$plant) {
    $farmSeatAllUid=(int)$ku['id']; $farmSeatAllToken=$_GET['once'] ?? null;
    db_tx(static function () use ($farmSeatAllUid, $farmSeatAllToken) {
        if (db_row('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$farmSeatAllUid])) action_token_consume_tx($farmSeatAllUid, 'farm_seat_all', $farmSeatAllToken);
        return false;
    });
    if (http_response_code() !== 409) http_response_code(404);
    exit;
}
// Скидка и опыт относятся к снимку техники; при её смене запрос отменяется.
$farmSeatAllSeeder=(int)$ku['seeder'];
$discount = (int)($effects['seeder_act_skid'] ?? 0);
$rat=bed_seat_rating($plant, $cfg, $ku, $effects, null);

if(($mc && isset($gos['id_plant'])) && $gos['id_plant']==$plant['id'] && $gos['type']=='rating')$rat=experience_multiply($rat,2);
$farmSeatAllUid=(int)$ku['id']; $sc='0'; $orat=0; $farmSeatAllShort='0'; $farmSeatAllToken=$_GET['once'] ?? null;
$planted=db_tx(function () use ($farmSeatAllUid, $plant, $time, $rat, $farmSeatAllToken, $farmSeatAllSeeder, $discount, &$sc, &$orat, &$farmSeatAllShort) {
    $user=db_row('SELECT `last_plant`, `level`, `seeder` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$farmSeatAllUid]);
    if (!$user || !action_token_consume_tx($farmSeatAllUid, 'farm_seat_all', $farmSeatAllToken)) return false;
    if ((int)$user['last_plant'] !== (int)$plant['id'] || (int)$user['seeder']<=0 || (int)$user['seeder']!==$farmSeatAllSeeder) return false;
    $current=db_row('SELECT `id`, `level`, `cena`, `rating`, `time_soil`, `time` FROM `kolhoz_plant` WHERE `id` = ? FOR SHARE', [(int)$plant['id']]);
    if (!$current || (int)$current['level']>(int)$user['level']) return false;
    // Изменённые сроки/опыт требуют нового снимка бонусов; цену можно перечитать.
    foreach (['rating','time_soil','time'] as $field) if ((string)$current[$field] !== (string)$plant[$field]) return false;
    if ($discount<0 || $discount>100) throw new \RuntimeException('Недопустимая скидка посадки');
    $price=sale_floor_ratio((string)$current['cena'], (string)(100-$discount), '100');
    $grounds=db_all("SELECT `id` FROM `kolhoz_ground` WHERE `id_user` = ? AND `id_plant` = 0 AND `cultivator` = '1' FOR UPDATE", [$farmSeatAllUid]);
    $count=count($grounds);
    if (!$count) return false;
    $sc=sale_integer_multiply($price,(string)$count);
    if (strlen($sc)>59) throw new \RuntimeException('Недопустимая стоимость посадки');
    if ($sc !== '0' && !wallet_spend($farmSeatAllUid, 'money', $sc)) {
        $farmSeatAllShort=(string)db_val('SELECT GREATEST(0, CAST(? AS DECIMAL(65,6)) - `money`) FROM `kolhoz_user` WHERE `id` = ?', [$sc,$farmSeatAllUid]);
        return false;
    }
    $n=db_exec("UPDATE `kolhoz_ground` SET `id_plant` = ?, `time_soil` = ?, `time_water` = ?, `soil` = '0', `time` = ? WHERE `id_user` = ? AND `id_plant` = 0 AND `cultivator` = '1'", [(int)$plant['id'],$time+$plant['time_soil'],$time+120,$plant['time']+$time,$farmSeatAllUid]);
    if ($n !== $count || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось засеять грядки');
    // Опыт начисляется один раз за каждую засеянную грядку.
    $orat=experience_multiply($rat,$count);
    if ($orat != 0) wallet_adjust($farmSeatAllUid, 'rating', $orat);
    update_mc($orat);
    if (random_int(1,100)===1) wallet_add($farmSeatAllUid, 'zont', 1);
    return true;
});
if (http_response_code() === 409) exit;
if ($planted) $_SESSION['rating']=$orat;
else { wallet_refresh($ku); $_SESSION['no_money']=$farmSeatAllShort; }
header("Location:?myfarm&".passgen());
exit;
}
else
{
bed_seat_choose($cfg, $ku);
[$q,$k_page,$page]=bed_catalog_page($cfg,$set);
$farmSeatAllChooseToken=action_token_issue((int)$ku['id'], 'farm_seat_choose');
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='images/plants/$post[id].png' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "".($ku['level']>=$post['level']?"<a href='?myfarm&seat_all&select=$post[id]".csrf_q()."&once=$farmSeatAllChooseToken'>":null)."<span>".hsc($post['name'])."</span>".($ku['level']>=$post['level']?"</a>":null)." <span class='minor'>, ".($ku['level']>=$post['level']?"цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[cena]</span></span>":"доступно с $post[level] уровня</span>")."</div><div class='small minor'> Время созревания: <span class='title'>".time_left($post['time'])."</span>, Время до удобрения: <span class='title'>".time_left($post['time_soil'])."</span><br>Доход: <img width='16' height='16' src='images/icons/money.png' alt='o'> <span>$post[money]</span>,
Опыт: <img width='16' height='16' src='images/icons/experience.png' alt='o'> <span>$post[rating]</span>,
Урожай: <span>$post[count]</span> <span>шт.</span></div></li>";
}
echo "</ul>";
if ($k_page>1)str("?myfarm&seat_all&",(int)$k_page,(int)$page); // Вывод страниц
}
echo "</div>";
include_once 'inc/foot.php';
}
}

/**
 * @param array<string,mixed> $cfg
 * @param array<mixed> $ku
 * @param array<string,mixed> $set
 * @param array<string,mixed> $effects
 * @param array<string,mixed>|null $gos
 */
function bed_seat_all_cellar(array $cfg, array &$ku, int $time, array $set, array $effects, ?array $gos, bool $mc): void
{
if(isset($_GET['mycellar']) && isset($_GET['seat_all2']))
{
echo '<div class="event"><h1>Магазин семян</h1></div>';
echo "<div class='content'>";
echo "<div class='content block'>";
if($ku['last_plant2']!=0)
{
csrf_check();
$plant2=db_fetch_array(db_querll("SELECT * FROM `kolhoz_plant2` WHERE `id` = ?", [(int)$ku['last_plant2']]));
if (!$plant2) {
    $cellarSeatAllUid=(int)$ku['id']; $cellarSeatAllToken=$_GET['once'] ?? null;
    db_tx(static function () use ($cellarSeatAllUid, $cellarSeatAllToken) {
        if (db_row('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$cellarSeatAllUid])) action_token_consume_tx($cellarSeatAllUid, 'cellar_seat_all', $cellarSeatAllToken);
        return false;
    });
    if (http_response_code() !== 409) http_response_code(404);
    exit;
}
// Скидка и опыт рассчитаны по снимку сеялки; его проверяет транзакция.
$rat=bed_seat_rating($plant2, $cfg, $ku, $effects, null);

if(($mc && isset($gos['id_plant2'])) && $gos['id_plant2']==$plant2['id'] && $gos['type']=='rating')$rat=experience_multiply($rat,2);
$cellarSeatAllUid=(int)$ku['id']; $cellarSeatAllToken=$_GET['once'] ?? null;
[$worked,$actualCost,$earned,$short]=manual_bulk_seat_all($cellarSeatAllUid, true, $time, $plant2, (int)$ku['seeder2'], (int)($effects['seeder2_act_skid'] ?? 0), $rat,
    static function () use ($cellarSeatAllUid, $cellarSeatAllToken): bool {
        if (!action_token_consume_tx($cellarSeatAllUid, 'cellar_seat_all', $cellarSeatAllToken)) return false;
        cellar_fill_initial_locked($cellarSeatAllUid);
        return true;
    });
if (http_response_code() === 409) exit;
if ($worked) $_SESSION['rating']=$earned;
if (!$worked) {
    if ($short !== '0') $_SESSION['no_rubies']=$short;
    echo '<div>'.($short !== '0' ? 'Недостаточно рубинов.' : 'Посадка недоступна.')." <a href='?mycellar'>В погреб</a></div>";
    include_once 'inc/foot.php';
    exit;
}
header("Location:?mycellar&".passgen());
exit;
}
else
{
bed_seat_choose($cfg, $ku);
[$q,$k_page,$page]=bed_catalog_page($cfg,$set);
$cellarSeatAllChooseToken=action_token_issue((int)$ku['id'], 'cellar_seat_choose');
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='".hsc(catalog_image('recipes', $post['id']))."' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "".($ku['level']>=$post['level']?"<a href='?mycellar&seat_all2&select=$post[id]".csrf_q()."&once=$cellarSeatAllChooseToken'>":null)."<span>".hsc($post['name'])."</span>".($ku['level']>=$post['level']?"</a>":null)." <span class='minor'>, ".($ku['level']>=$post['level']?"цена: </span><span><img width='16' height='16' src='images/icons/ruby.png' alt='o'><span class='title'>$post[cena]</span></span>":"доступно с $post[level] уровня</span>")."</div><div class='small minor'> Время созревания: <span class='title'>".time_left($post['time'])."</span>, Время до удобрения: <span class='title'>".time_left($post['time_soil2'])."</span><br>Доход: <img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span>$post[rubies]</span>,
Опыт: <img width='16' height='16' src='images/icons/experience.png' alt='o'> <span>$post[rating]</span>,
Готово: <span>$post[count]</span> <span>банок</span></div></li>";
}
echo "</ul>";
if ($k_page>1)str("?mycellar&seat_all2&",(int)$k_page,(int)$page); // Вывод страниц
}
echo "</div>";
include_once 'inc/foot.php';
}
}

/**
 * @param array<string,mixed> $cfg
 * @param array<mixed> $ku
 * @param array<string,mixed> $set
 * @param array<string,mixed> $effects
 * @param array<string,mixed>|null $gos
 */
function bed_seat_all_pond(array $cfg, array &$ku, int $time, array $set, array $effects, ?array $gos, bool $mc): void
{
if(isset($_GET['f_myfarm']) && isset($_GET['seat_all']))
{
echo '<div class="event"><h1>Магазин мальков</h1></div>';
echo "<div class='content'>";
echo "<div class='content block'>";
if($ku['last_plant_f']!=0)
{
csrf_check();
$plant=db_fetch_array(db_querll("SELECT * FROM `kolhoz_fish` WHERE `id` = ?", [(int)$ku['last_plant_f']]));

if (!$plant) {
    $pondSeatUid=(int)$ku['id']; $pondSeatToken=$_GET['once'] ?? null;
    db_tx(static function () use ($pondSeatUid, $pondSeatToken) {
        if (db_row('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$pondSeatUid])) action_token_consume_tx($pondSeatUid, 'pond_seat_all', $pondSeatToken);
        return false;
    });
    if (http_response_code() !== 409) http_response_code(404);
    exit;
}
$rat=bed_seat_rating($plant, $cfg, $ku, $effects, null);


$pondSeatUid=(int)$ku['id']; $pondSeatToken=$_GET['once'] ?? null;
[$worked,$pondSeatCost,$earned,$short]=manual_bulk_seat_all($pondSeatUid, false, $time, $plant, (int)$ku['seeder_f'], (int)($effects['seeder_f_act_skid'] ?? 0), $rat,
    static function () use ($pondSeatUid, $pondSeatToken): bool {
        if (!action_token_consume_tx($pondSeatUid, 'pond_seat_all', $pondSeatToken)) return false;
        pond_fill_initial_locked($pondSeatUid);
        return true;
    });
if (http_response_code() === 409) exit;
if ($worked) $_SESSION['rating']=$earned;
else {
    if ($short !== '0') $_SESSION['no_money']=$short;
    echo '<div>'.($short !== '0' ? 'Недостаточно монет.' : 'Запуск недоступен.')." <a href='?f_myfarm'>В пруды</a></div>";
    include_once 'inc/foot.php';
    exit;
}

header("Location:?f_myfarm&".passgen());
exit;
}
else
{
bed_seat_choose($cfg, $ku);
[$q,$k_page,$page]=bed_catalog_page($cfg,$set);
$pondSeatChooseToken=action_token_issue((int)$ku['id'],'pond_seat_choose');
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='".hsc(catalog_image('fish', $post['id']))."' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "".($ku['level']>=$post['level']?"<a href='?f_myfarm&seat_all&select=$post[id]".csrf_q()."&once=$pondSeatChooseToken'>":null)."<span>".hsc($post['name'])."</span>".($ku['level']>=$post['level']?"</a>":null)." <span class='minor'>, ".($ku['level']>=$post['level']?"цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[cena]</span></span>":"доступно с $post[level] уровня</span>")."</div><div class='small minor'> Время роста: <span class='title'>".time_left($post['time'])."</span>, Время до удобрения: <span class='title'>".time_left($post['time_soil'])."</span><br>Доход: <img width='16' height='16' src='images/icons/money.png' alt='o'> <span>$post[money]</span>,
Опыт: <img width='16' height='16' src='images/icons/experience.png' alt='o'> <span>$post[rating]</span>,
Улов: <span>$post[count]</span> <span>шт.</span></div></li>";
}
echo "</ul>";
if ($k_page>1)str("?f_myfarm&seat_all&",(int)$k_page,(int)$page); // Вывод страниц
}
include_once 'inc/foot.php';
}
}


/**
 * Первый шаг массовой посадки выдаёт разрешение только на выбранное действие.
 * @param array<string,mixed> $cfg
 * @param array<mixed> $ku
 */
function bed_seat_choose(array $cfg, array $ku): void
{
    if (isset($_GET['once']) && !isset($_GET['select'])) {
        csrf_check();
        http_response_code(409);
        exit;
    }
    $selected = (int)($_GET['select'] ?? 0);
    $catalog = $cfg['catalog'];
    if ($catalog === 'kolhoz_plant' && !farm_can_plant($selected)) return;
    if (!$selected || !db_val("SELECT 1 FROM `$catalog` WHERE `id` = ? AND `level` <= ?", [$selected, $ku['level']])) return;

    csrf_check();
    $uid = (int)$ku['id'];
    $token = $_GET['once'] ?? null;
    $chosen = db_tx(static function () use ($cfg, $catalog, $uid, $selected, $token): bool {
        $columns = $cfg['pond'] ? '`level`, `seeder_f`' : '`level`';
        $user = db_row("SELECT $columns FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE", [$uid]);
        if (!$user || !action_token_consume_tx($uid, $cfg['prefix'].'_seat_choose', $token)) return false;
        if ($cfg['pond'] && ((int)$user['level'] < 30 || (int)$user['seeder_f'] <= 0)) return false;
        if ($cfg['cellar']) cellar_fill_initial_locked($uid);
        $lock = $cfg['pond'] ? ' FOR SHARE' : '';
        if (!db_row("SELECT `id` FROM `$catalog` WHERE `id` = ? AND `level` <= ?$lock", [$selected, $user['level']])) return false;
        if ($cfg['pond']) pond_fill_initial_locked($uid);
        $column = $cfg['pond'] ? 'last_plant_f' : 'last_plant'.$cfg['suffix'];
        if (db_exec("UPDATE `kolhoz_user` SET `$column` = ? WHERE `id` = ?", [$selected, $uid]) < 0) {
            throw new RuntimeException('Не удалось сохранить выбор');
        }
        return true;
    });
    if (http_response_code() === 409) exit;
    if (!$chosen) {
        if ($cfg['cellar']) {
            echo "<div>Выбор недоступен. <a href='?mycellar'>В погреб</a></div>";
            include_once 'inc/foot.php';
        } else {
            header('Location:?'.$cfg['route']);
        }
        exit;
    }
    $once = action_token_issue($uid, $cfg['prefix'].'_seat_all');
    header('Location:?'.$cfg['route'].'&seat_all'.$cfg['suffix'].csrf_q().'&once='.$once);
    exit;
}
