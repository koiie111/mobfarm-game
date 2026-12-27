<?php
// Эти страницы подключает диспетчер после проверки текущего игрока.
if (!isset($ku) || !is_array($ku) || !isset($ku['id'], $ku['level']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once __DIR__ . '/lib/action_token.php';
require_once __DIR__ . '/lib/experience.php';
$time ??= time(); 
if($ku['level']<35)
{
echo "<div class='block'>";
echo 'Лотерея доступна с 35 уровня)Не будьте такими азартными:D';
echo'</div>'; 
include_once 'inc/foot.php';
return;
}
if ((int)$ku['level'] >= 150000) {
    echo "<div class='block'>Лотерея недоступна для этого уровня.</div>";
    include_once 'inc/foot.php';
    return;
}
if(isset($_GET['start']))
{
csrf_check();
$money=20000000;

$lottery_token=$_GET['once'] ?? null;
$lottery_error = null;
$lottery_effects = array_intersect_key(get_defined_vars(), array_flip(['opyt1_act', 'drakon_act', 'acva_act', 'school_act', 'lib_act', 'sc_act', 'vtr_act', 'dexp5', 'dexp']));
$lotteryCollectiveId=isset($mc) && is_array($mc) && !empty($mc['id']) && (int)$mc['id']>0 ? (int)$mc['id'] : null;
$lottery_success = db_tx(function () use ($lottery_effects, $lottery_token, $lotteryCollectiveId, &$lottery_error, &$ku, &$lottery_bought, &$money, &$pet, &$pet1, &$peta, &$pets, &$plant, &$plant2, &$plants, &$pre, &$pre1, &$pre2, &$pre3, &$pre4, &$pre5, &$prec, &$prec1, &$prec2, &$ps, &$random, &$rat, &$rating, &$rc, &$rd, &$rde, &$rg, &$rge, &$rhp, &$rhpe, &$rk, &$rk1, &$rk2, &$rk3, &$rm, &$rm1, &$rm2, &$rose, &$rose1, &$rose12, &$rosek, &$rr, &$rr1, &$rr2, &$rr3, &$rr4, &$rr5, &$rr6, &$rrat, &$rrc, &$rrc1, &$rrc2, &$rsc, &$rsc1, &$rsc2, &$rsce, &$rsce1, &$rsce2, &$rsh, &$rshe, &$rya, &$ryae, &$time, &$timee) {
$lottery_user = db_run('SELECT level FROM kolhoz_user WHERE id = ? FOR UPDATE', [(int)$ku['id']]);
if (!($lottery_user instanceof \mysqli_result)) throw new \RuntimeException('Не удалось проверить уровень игрока');
$lottery_user = db_fetch_assoc($lottery_user);
if (!$lottery_user || (int)$lottery_user['level'] < 35) return 'level';
if ((int)$lottery_user['level'] >= 150000) return 'unsupported_level';
if (!action_token_consume_tx((int)$ku['id'], 'lottery', $lottery_token)) return false;
if (!wallet_spend((int)$ku['id'], 'money', $money)) return false;
// Сначала блокируем колхоз, затем его участника: снимок страницы мог устареть.
$lottery_collective = false;
if ($lotteryCollectiveId !== null) {
    $lottery_ct = db_query('SELECT id FROM kolhoz_collective WHERE id = ? FOR UPDATE', [$lotteryCollectiveId]);
    if ($lottery_ct === false) throw new \RuntimeException('Не удалось проверить колхоз');
    if (db_fetch_assoc($lottery_ct)) {
        $lottery_member = db_query('SELECT id FROM kolhoz_collective_user WHERE id_collective = ? AND id_user = ? FOR UPDATE', [$lotteryCollectiveId, (int)$ku['id']]);
        if ($lottery_member === false) throw new \RuntimeException('Не удалось проверить участие в колхозе');
        $lottery_collective = (bool)db_fetch_assoc($lottery_member);
    }
}
$lottery_bought=1;

$rm=random_int(0,550);
$rm1=random_int(0,250);
$rm2=random_int(0,150);
$rrc=random_int(0,500);
$rg=random_int(0,500);

$rrc1=random_int(0,250);
$rrc2=random_int(0,20);
$pet=random_int(0,100);
$plant=random_int(0,120);
$plant2=random_int(0,100);
$pet1=random_int(0,100);
$rr=random_int(0,2320);
$rr1=random_int(0,1160);
$rr2=random_int(0,1000);
$rr3=random_int(0,1000);
$rr4=random_int(0,120);
$rr5=random_int(0,100);
$rr6=random_int(0,30);

$rsh=random_int(0,150);
$rya=random_int(0,130);
$rd=random_int(0,120);
$rsc=random_int(0,140);
$rsc1=random_int(0,140);
$rsc2=random_int(0,140);

$rhp=random_int(0,110);
$rc=random_int(0,110);
$rk=random_int(0,3010);
$rk1=random_int(0,2010);
$rk2=random_int(0,1010);
$rk3=random_int(0,150);
$rose=random_int(0,110);
$rose12=random_int(0,110);
$rose1=random_int(0,110);

if($ku['level']>=34 && $ku['level']<150000)
{
$rrat=random_int(300,3000);
$rating=intval("".$rrat."00000");
$rat=experience_universal((string)$rating, $lottery_effects, isset($lottery_effects['dexp']), [
    isset($lottery_effects['opyt1_act']) ? ($ku['opyt1'] ?? 0) : 0,
    isset($lottery_effects['acva_act']) ? 500 : 0,
]);
if(isset($lottery_effects['dexp5']))$rat=experience_multiply($rat,5);
$rating=$rat;

}
if(isset($rat))$ku['rating']=plus_rating($rat);

if($rsh==10 || $rsh==40 || $rsh==70 || $rsh==100)
{
$timee=3600;
if (db_exec("UPDATE `kolhoz_user` SET `time_shmel` = GREATEST(COALESCE(CAST(`time_shmel` AS SIGNED), 0), ?) + ? WHERE `id` = ?", [$time, $timee, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());
if (db_exec("UPDATE `kolhoz_user` SET `time_shmel_lottery` = GREATEST(COALESCE(CAST(`time_shmel_lottery` AS SIGNED), 0), ?) + ? WHERE `id` = ?", [$time, $timee, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());

$rshe=1;
}
if($rose==100 || $rose==200 || $rose==300 || $rose==500)
{
if (db_val('SELECT `id` FROM `kolhoz_plant` WHERE `id` = ? FOR SHARE', [55]) === null) {
    $lottery_error = 'missing_prize';
    return false;
}
if (db_query("INSERT INTO `kolhoz_warehouse` SET `id_user` = '$ku[id]', `id_plant` = '55', `count` = '1000000',`arena` = '0',`fish` = '0'") === false) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());

$rosek=1;
}
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_petground` WHERE `id_user` = '$ku[id]'"),0)<25)
if($pet==5 || $pet==40)
{
$random=random_int(1,46);
$pet=db_row('SELECT * FROM `kolhoz_pet` WHERE `id` = ? FOR SHARE', [$random]);
if ($pet === null) {
    $lottery_error = 'missing_prize';
    return false;
}
if (db_query("INSERT INTO `kolhoz_petground` SET `id_user` = '$ku[id]', `id_pet` = '$random', `time` = '0',`time_money` = '0',`level` = '1',`time_money2` = '0',`time_rf` = '0',`last_rf` = '1'") === false) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());
$pets=1;
}
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_petground` WHERE `id_user` = '$ku[id]'"),0)<25)
if($pet1==8 || $pet1==40)
{
if (db_query("INSERT INTO `kolhoz_petground` SET `id_user` = '$ku[id]', `id_pet` = '0', `time` = '0',`time_money` = '0',`level` = '1',`time_money2` = '0',`time_rf` = '0',`last_rf` = '1'") === false) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());
$peta=1;
}
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = '$ku[id]'"),0)<35)
if($plant==4 || $plant==8 || $plant==16 || $plant==32)
{
if (db_query("INSERT INTO `kolhoz_ground` SET `id_user` = '$ku[id]', `id_plant` = '0', `soil` = '0',`time` = '0',`time_water` = '0',`time_soil` = '0',`cultivator` = '0',`first` = '0'") === false) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());
$plants=1;
}
if($lottery_collective && $lotteryCollectiveId !== null && $rrc==200)
{
if (db_exec("INSERT INTO `kolhoz_collective_cash` (`id_user`,`id_collective`,`type`,`time`,`count`) VALUES (?,?,'rubies',?,?)", [(int)$ku['id'],$lotteryCollectiveId,$time,2000]) !== 1) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи');
ct_wallet_add($lotteryCollectiveId, 'rubies', 2000);

$prec=1;
}
if($lottery_collective && $lotteryCollectiveId !== null && ($rrc1==20 || $rrc1==30 || $rrc1==90 || $rrc1==100))
{
if (db_exec("INSERT INTO `kolhoz_collective_cash` (`id_user`,`id_collective`,`type`,`time`,`count`) VALUES (?,?,'rubies',?,?)", [(int)$ku['id'],$lotteryCollectiveId,$time,1000]) !== 1) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи');
ct_wallet_add($lotteryCollectiveId, 'rubies', 1000);

$prec1=1;
}
if($lottery_collective && $lotteryCollectiveId !== null && ($rrc2==20 || $rrc2==30 || $rrc2==90 || $rrc2==100))
{
if (db_exec("INSERT INTO `kolhoz_collective_cash` (`id_user`,`id_collective`,`type`,`time`,`count`) VALUES (?,?,'rubies',?,?)", [(int)$ku['id'],$lotteryCollectiveId,$time,20]) !== 1) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи');
ct_wallet_add($lotteryCollectiveId, 'rubies', 20);
$prec2=1;
}

if($rya==10 || $rya==40 || $rya==70 || $rya==100)
{
$timee=3600;
if (db_exec("UPDATE `kolhoz_user` SET `time_yastreb` = GREATEST(COALESCE(CAST(`time_yastreb` AS SIGNED), 0), ?) + ? WHERE `id` = ?", [$time, $timee, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());

$ryae=1;
}
if($rd==10 || $rd==40 || $rd==70 || $rd==100)
{
$timee=3600;
if (db_exec("UPDATE `kolhoz_user` SET `time_drakon` = GREATEST(COALESCE(CAST(`time_drakon` AS SIGNED), 0), ?) + ? WHERE `id` = ?", [$time, $timee, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());

$rde=1;
}
if($rg==10 || $rg==40 || $rg==70 || $rg==100)
{
$timee=10800;
if (db_exec("UPDATE `kolhoz_user` SET `time_drakon` = GREATEST(COALESCE(CAST(`time_drakon` AS SIGNED), 0), ?) + ? WHERE `id` = ?", [$time, $timee, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());
if (db_exec("UPDATE `kolhoz_user` SET `time_yastreb` = GREATEST(COALESCE(CAST(`time_yastreb` AS SIGNED), 0), ?) + ? WHERE `id` = ?", [$time, $timee, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());
if (db_exec("UPDATE `kolhoz_user` SET `time_shmel` = GREATEST(COALESCE(CAST(`time_shmel` AS SIGNED), 0), ?) + ? WHERE `id` = ?", [$time, $timee, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());

$rge=1;
}
if($rsc==10 || $rsc==40 || $rsc==70 || $rsc==100)
{
$timee=3600;
if (db_exec("UPDATE `kolhoz_user` SET `scarecrow_time` = GREATEST(COALESCE(CAST(`scarecrow_time` AS SIGNED), 0), ?) + ? WHERE `id` = ?", [$time, $timee, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());
if (db_exec("UPDATE `kolhoz_user` SET `scarecrow_time_lottery` = GREATEST(COALESCE(CAST(`scarecrow_time_lottery` AS SIGNED), 0), ?) + ? WHERE `id` = ?", [$time, $timee, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());

$rsce=1;
}
if($rsc1==10 || $rsc1==40 || $rsc1==70 || $rsc1==100)
{
$timee=36000;
if (db_exec("UPDATE `kolhoz_user` SET `scarecrow_time` = GREATEST(COALESCE(CAST(`scarecrow_time` AS SIGNED), 0), ?) + ? WHERE `id` = ?", [$time, $timee, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());

$rsce1=1;
}
if($rsc2==5 || $rsc2==9 || $rsc2==10)
{
$timee=360000;
if (db_exec("UPDATE `kolhoz_user` SET `scarecrow_time` = GREATEST(COALESCE(CAST(`scarecrow_time` AS SIGNED), 0), ?) + ? WHERE `id` = ?", [$time, $timee, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());

$rsce2=1;
}
if($rr==5 || $rr==12 || $rr==14 || $rr==17)
{
wallet_add((int)$ku['id'], 'rubies', 10000);
if (db_query('INSERT INTO `kolhoz_lottery` SET `nick` = ?, `present` = ?, `time` = ?, `id_user` = ?', [(string)$ku['nick'], 10000, (int)$time, (int)$ku['id']]) === false) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());
$pre=1;
}
if($rr2==5 || $rr2==7 || $rr2==9 || $rr2==10)
{
wallet_add((int)$ku['id'], 'rubies', 5000);
if (db_query('INSERT INTO `kolhoz_lottery` SET `nick` = ?, `present` = ?, `time` = ?', [(string)$ku['nick'], 5000, (int)$time]) === false) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());
$pre1=1;
}
if($rr3==18 || $rr3==22 || $rr3==23 || $rr3==25)
{
wallet_add((int)$ku['id'], 'rubies', 2000);
if (db_query('INSERT INTO `kolhoz_lottery` SET `nick` = ?, `present` = ?, `time` = ?, `id_user` = ?', [(string)$ku['nick'], 2000, (int)$time, (int)$ku['id']]) === false) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());
$pre2=1;
}
if($rr4==15 || $rr4==16 || $rr4==17 || $rr4==18)
{
wallet_add((int)$ku['id'], 'rubies', 1000);
if (db_query('INSERT INTO `kolhoz_lottery` SET `nick` = ?, `present` = ?, `time` = ?, `id_user` = ?', [(string)$ku['nick'], 1000, (int)$time, (int)$ku['id']]) === false) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());
$pre3=1;
}
if($rr5==2 || $rr5==21 || $rr5==22 || $rr5==23)
{
wallet_add((int)$ku['id'], 'rubies', 100);
if (db_query('INSERT INTO `kolhoz_lottery` SET `nick` = ?, `present` = ?, `time` = ?, `id_user` = ?', [(string)$ku['nick'], 100, (int)$time, (int)$ku['id']]) === false) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());
$pre4=1;
}
if($rr6==1 || $rr6==9 || $rr6==20 || $rr6==25)
{
wallet_add((int)$ku['id'], 'rubies', 10);
$pre5=1;
}
if($rhp==10 || $rhp==40 || $rhp==70 || $rhp==100)
{
$timee=3600;
$ps=500;
if (db_exec("UPDATE `kolhoz_user` SET `hydropinics_time` = GREATEST(COALESCE(CAST(`hydropinics_time` AS SIGNED), 0), ?) + ?, `hydropinics_type` = ? WHERE `id` = ?", [$time, $timee, $ps, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());
$lottery_user_id = (int)$ku['id'];
$lottery_had_hydro_time = array_key_exists('hydropinics_time', $ku);
$lottery_old_hydro_time = $ku['hydropinics_time'] ?? null;
db_tx_on_rollback(static function () use ($lottery_user_id, $lottery_had_hydro_time, $lottery_old_hydro_time): void {
    global $ku;
    if (!isset($ku['id']) || (int)$ku['id'] !== $lottery_user_id) return;
    if ($lottery_had_hydro_time) $ku['hydropinics_time'] = $lottery_old_hydro_time;
    else unset($ku['hydropinics_time']);
});
$ku['hydropinics_time']=db_val("SELECT `hydropinics_time` FROM `kolhoz_user` WHERE `id` = ?", [(int)$ku['id']]);
$rhpe=1;
}

if (db_query("UPDATE `kolhoz_user` SET `lot_time2` = '".time()."' WHERE `id` = '$ku[id]' LIMIT 1") === false) throw new \RuntimeException('Не удалось сохранить выигрыш лотереи: ' . db_error());
return true;
});
if (http_response_code() === 409) exit;
if ($lottery_success === 'unsupported_level') {
    echo "<div class='block'>Лотерея недоступна для этого уровня.</div>";
    include_once 'inc/foot.php';
    return;
}
if ($lottery_error === 'missing_prize') {
    wallet_refresh($ku);
    http_response_code(409);
    echo "<div class='block'>Розыгрыш недоступен: отсутствует описание приза. Билет не оплачен.</div>";
    include_once 'inc/foot.php';
    return;
}
if ($lottery_success === 'level') {
    echo "<div class='block'>Лотерея доступна с 35 уровня)Не будьте такими азартными:D</div>";
    include_once 'inc/foot.php';
    return;
}
if ($lottery_success) {
echo "<div class='feedback'><img width='16' height='16' src='images/icons/experience.png' alt='o'> Опыт +<span>$rat</span></div>";
}

else
{
wallet_refresh($ku);
$_SESSION['no_money']=max(0, $money-$ku['money']);
header("Location:?lottery"); exit;
}
}
$lottery_page_token=action_token_issue((int)$ku['id'], 'lottery');
echo "<div class='event'><h1>Лотерея ''Спринт''</h1></div>";
echo "<div class='content'><div class='block'>";
echo "<ul><li><img width='16' height='16' src='images/icons/ticket.png' alt='o' />
<a href='?lottery&start=1".csrf_q()."&once=$lottery_page_token'>Купить билет</a> <span><img width='16' height='16' src='images/icons/money.png' alt='o'> <span class='title'>20''000'000</span></span>
</li>
";
if(isset($lottery_bought))

{
echo "<li class='title pt'>Ваш выигрыш:</li>";
echo "<li><span><ul>";
echo "<li><span><img width='16' height='16' src='images/icons/experience.png' alt='o' /> <span class='title'>".rating($rat)."</span><span class='minor'> (<span>".(number_format($rat))."</span>)</span></span></span></li>";

if(isset($pre))echo "<li><span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>10,000</span></li>";
echo "<li></li></ul></span></li>";
if(isset($pre1))echo "<li><span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>5'000</span></li>";
echo "<li></li></ul></span></li>";
if(isset($pre2))echo "<li><span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>2'000</span></li>";
echo "<li></li></ul></span></li>";
if(isset($pre3))echo "<li><span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>1'000</span></li>";
echo "<li></li></ul></span></li>";
if(isset($pre4))echo "<li><span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>100</span></li>";
echo "<li></li></ul></span></li>";
if(isset($pre5))echo "<li><span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>10</span></li>";
echo "<li></li></ul></span></li>";
if(isset($prec))echo "<li><span>В колхозную кассу от вашего имени добавляется <img width='16' height='16' src='images/icons/ruby.png' alt='o'><span class='title'>2'000</span></li>";
echo "<li></li></ul></span></li>";
if(isset($prec1))echo "<li><span>В колхозную кассу от вашего имени добавляется <img width='16' height='16' src='images/icons/ruby.png' alt='o'><span class='title'>1'000</span></li>";
echo "<li></li></ul></span></li>";
if(isset($prec2))echo "<li><span>В колхозную кассу от вашего имени добавляется <img width='16' height='16' src='images/icons/ruby.png' alt='o'><span class='title'>20</span></li>";
echo "<li></li></ul></span></li>";
if(isset($pets))echo "<li><span><img src='images/pets/$random.png' alt='o'> Новый загон с животным <span class='title'>".hsc($pet['name'])."</span>!</li>";
echo "<li></li></ul></span></li>";
if(isset($plants))echo "<li><span><img src='images/dirt_new.jpg' alt='o'> <span class='title'> Новая грядка</span>!</li>";
echo "<li></li></ul></span></li>";
if(isset($peta))echo "<li><span><img src='images/dirt_new.jpg' alt='o'> <span class='title'> Новый загон</span>!</li>";
echo "<li></li></ul></span></li>";
if(isset($prk2))echo "<li><span><img width='16' height='16' src='images/icons/almaz.png' alt='o'> <span class='title'>100</span></li>";
echo "<li></li></ul></span></li>";
if(isset($rosek))echo "<li><span><img src='images/plants/55.png' alt='o'> <span class='epic'> Розы</span> <span class='title'>1000000 штук</span></li>";

if(isset($rsce1))echo "<li><span><img src='images/scarecrow.png' alt='o'><span class='epic'> Пугало</span> на <span class='title'>10 часов!</span></li>";
if(isset($rsce2))echo "<li><span><img src='images/scarecrow.png' alt='o'><span class='epic'> Пугало</span> на <span class='title'>4 дня 4 часа!</span></li>";

if(isset($rsce))echo "<li><span><img src='images/scarecrow.png' alt='o'><span class='epic'> Пугало</span> на <span class='title'>1 час!</span></li>";
if(isset($rhpe))echo "<li><span><img src='images/hydropinics.png' alt='o'> <span class='epic'> Гидропоника</span> на <span class='title'>1 час!</span> <br/>Итого: <span class='title'>+500%</span> на <span class='title'>".time_left($ku['hydropinics_time']-$time)."</span></li></li>";
if(isset($rshe))echo "<li><span><img src='images/bumblebee1.png' alt='o'> Эффект от вертолета <span class='epic'>Шмель</span> на <span class='title'>1 час!</span></li>";
if(isset($ryae))echo "<li><span><img ' src='images/hawk1.png' alt='o'> Эффект от вертолета <span class='epic'>Ястреб</span> на <span class='title'>1 час!</span></li>";
if(isset($rde))echo "<li><span><img src='images/dragon1.png' alt='o'> Эффект от вертолета  <span class='epic'>Дракон</span> на <span class='title'>1 час!</span></li>";
if(isset($rge))echo "<li><span><img src='images/grom1.png' alt='o'> Эффект от вертолета  <span class='epic'>Гром</span> на <span class='title'>3 часа!</span></li>";
}
?>
<?php 
echo "<li class='pt minor'><span>Опыт, монеты, рубины,<br/>вертолёты, пугало, грядки, загоны,<br/>растения, животные, гидропоника 500% и многое другое.<br/>С каждым уровнем время до следующей лотереи увеличивается.</span></li>";

echo "</ul></div>";


include_once 'inc/foot.php';
?>