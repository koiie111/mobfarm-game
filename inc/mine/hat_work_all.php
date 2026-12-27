<?php
if (!isset($_GET['mymine'], $_GET['hat_work_all'], $ku, $time)) return;
require_once 'inc/lib/action_token.php';
require_once 'inc/lib/sale_decimal.php';
require_once 'inc/lib/tech.php';
require_once 'inc/lib/experience.php';

$uid = (int)$ku['id'];
$selected = (int)$ku['last_mine'];
$choice = (int)($_GET['select'] ?? 0);
$token = $_GET['once'] ?? null;
$expectedSkill = (int)$ku['mine'];
$shortage = null;
if (!$selected && !$choice && $token !== null) {
    action_token_session();
    $entry=is_string($token) ? ($_SESSION['action_tokens'][$token] ?? null) : null;
    if (!is_array($entry) || ($entry['uid'] ?? null)!==$uid || ($entry['scope'] ?? null)!=='mine_work_all_0'
        || !is_int($entry['expires'] ?? null) || $entry['expires']<=time()) { http_response_code(409); exit; }
}
if ($selected || $choice) {
    $bonuses = [
        'dragon' => isset($drakon_act), 'aqua' => isset($acva_act), 'scarecrow' => isset($sc_act), 'windmill' => isset($vtr_act),
        'school' => isset($school_act), 'mine' => $mine_act ?? 0, 'bee' => isset($shmel_act),
        'library' => isset($lib_act), 'double' => isset($dexp), 'five' => isset($dexp5),
        'order' => isset($mc) && ($gos['id_plant2'] ?? null) == $selected && ($gos['type'] ?? null) === 'rating',
    ];
    $result = db_tx(function () use ($uid, $selected, $choice, $token, $expectedSkill, $time,
        $bonuses, &$shortage) {
        $player = db_row('SELECT level, mine, last_mine, money FROM kolhoz_user WHERE id = ? FOR UPDATE', [$uid]);
        if (!$player || !action_token_consume_tx($uid, 'mine_work_all_'.$selected, $token)) return false;
        if ((int)$player['level'] < 9 || $expectedSkill <= 0 || (int)$player['mine'] !== $expectedSkill
            || (int)$player['last_mine'] !== $selected) return false;
        if ($selected && $choice) return false;
        $resource = db_row('SELECT id, level, cena, rating, time_soil2, time FROM kolhoz_quarry WHERE id = ? FOR SHARE', [$selected ?: $choice]);
        if (!$resource || (int)$resource['level'] > (int)$player['level']) return false;
        $mines = db_all('SELECT id FROM kolhoz_mine WHERE id_user = ? AND id_plant2 = 0 AND bomb = 1 ORDER BY id FOR UPDATE', [$uid]);
        if (!$mines) return false;
        if (!$selected) {
            if (db_exec('UPDATE kolhoz_user SET last_mine = ? WHERE id = ?', [$choice, $uid]) !== 1) {
                throw new \RuntimeException('Не удалось сохранить выбор добычи');
            }
            return 'selected';
        }

        // У массовой добычи отдельный бонус. В действующих правилах он отсутствует.
        $currentTech = tech_bonuses($player, null, $time);
        [$percent, $places] = sale_decimal_parts((string)($currentTech['skidko_act_skid'] ?? 0));
        $hundred = '100'.str_repeat('0', $places);
        $unitPrice = sale_floor_ratio((string)$resource['cena'], sale_integer_subtract($hundred, $percent), $hundred);
        $cost = sale_integer_multiply($unitPrice, (string)count($mines));
        [$balance, $scale] = sale_decimal_parts((string)$player['money']);
        $scaledCost = $cost.str_repeat('0', $scale);
        if (sale_integer_compare($scaledCost, $balance) > 0) {
            $digits = str_pad(sale_integer_subtract($scaledCost, $balance), $scale + 1, '0', STR_PAD_LEFT);
            $shortage = $scale ? substr($digits, 0, -$scale).'.'.substr($digits, -$scale) : $digits;
            return false;
        }
        if ($cost !== '0' && !wallet_spend($uid, 'money', $cost)) return false;
        $ids = array_column($mines, 'id');
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $changed = db_exec("UPDATE `kolhoz_mine` SET `id_plant2` = ?, time_soil2 = ?, time_water2 = ?, soil2 = 0, time = ?
            WHERE id_user = ? AND id_plant2 = 0 AND bomb = 1 AND id IN ($marks)",
            [$selected, $time + $resource['time_soil2'], $time + 120, $time + $resource['time'], $uid, ...$ids]);
        if ($changed !== count($ids)) throw new \RuntimeException('Не удалось запустить добычу');

        $base = $resource['rating'];
        $rating = experience_compose_exact((string)$base, [
            $bonuses['dragon'] ? 300 : 0, $bonuses['aqua'] ? 500 : 0,
            $bonuses['scarecrow'] ? 100 : 0, $bonuses['windmill'] ? 300 : 0, $bonuses['school'] ? 100 : 0,
            (float)$bonuses['mine'] * ($bonuses['bee'] ? 2 : 1),
            $bonuses['library'] ? 50 : 0,
        ], $bonuses['double']);
        if ($bonuses['five']) $rating = experience_multiply($rating,5);
        if ($bonuses['order']) $rating = experience_multiply($rating,2);
        $total = experience_multiply($rating,$changed);
        if ($total != 0) wallet_adjust($uid, 'rating', $total);
        update_mc($total);
        return $total;
    });
    if (http_response_code() === 409) exit;
    if ($result === 'selected') {
        header('Location:?mymine&hat_work_all&once='.action_token_issue($uid, 'mine_work_all_'.$choice).csrf_q());
        exit;
    }
    if ($result !== false) $_SESSION['rating'] = $result;
    if ($shortage !== null) $_SESSION['mine_work_shortage'] = $shortage;
    header('Location:?mymine&'.passgen());
    exit;
}
if ($expectedSkill <= 0 || !db_val('SELECT id FROM kolhoz_mine WHERE id_user = ? AND id_plant2 = 0 AND bomb = 1 LIMIT 1', [$uid])) return;
echo '<div class="event"><h1>Что можно добыть...</h1></div><div class="content">';
$choiceToken = action_token_issue($uid, 'mine_work_all_0');
$count = (int)db_val('SELECT COUNT(*) FROM kolhoz_quarry');
if (!$count) echo 'Список пуст...';
$pageSize = max(1, (int)($set['p_str'] ?? 10));
$k_page = k_page($count, $pageSize);
$page = page($k_page);
$resources = db_all('SELECT id, name, level, cena, time, money, rating, `count` FROM kolhoz_quarry ORDER BY level, id LIMIT ?, ?',
    [($page - 1) * $pageSize, $pageSize]);
echo "<ul>";
foreach ($resources as $post) {
    $resourceId = (int)$post['id'];
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='images/mine/$resourceId.png' alt='o' class='portrait'><br><br><br>";
echo "<div class='small'>";
echo "<div class='blockings'>";

echo "".($ku['level']>=$post['level']?"<a href='?mymine&hat_work_all&select=$resourceId&once=$choiceToken".csrf_q()."'>":null)."<span>".hsc($post['name'])."</span>".($ku['level']>=$post['level']?"</a>":null)." <span class='minor'>, ".($ku['level']>=$post['level']?"цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>".hsc($post['cena'])."</span></span>":"доступно с ".(int)$post['level']." уровня</span>")."</div><div class='small minor'>
<img width='16' height='16' src='images/icons/times.png' alt='o'> Время добычи: <span class='title'>".time_left($post['time'])."</span>
<br><img width='16' height='16' src='images/icons/moneyplus.png' alt='o'> Доход: <img width='16' height='16' src='images/icons/money.png' alt='o'> <span class='title'>".hsc($post['money'])."</span>
<br><img width='16' height='16' src='images/icons/experience.png' alt='o'> Опыт: <img width='16' height='16' src='images/icons/experience.png' alt='o'> <span class='title'>".hsc($post['rating'])."</span>
<br>Количество: <span class='title'>".hsc($post['count'])."</span> <span></span></div></div></li>";
}
echo "</ul>";
if ($k_page>1)str("?mymine&hat_work_all".csrf_q()."&",$k_page,$page); // Вывод страниц
echo "</div>";
include_once 'inc/foot.php';
?>
