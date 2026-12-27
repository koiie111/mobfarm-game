<?php
declare(strict_types=1);

require_once __DIR__ . '/experience.php';
require_once __DIR__ . '/manual_water.php';
require_once __DIR__ . '/manual_pond_water.php';

/**
 * @param array<string, mixed> $cfg
 * @param array<string, mixed> $ku
 * @param array<string, mixed> $effects
 */
function bed_water(array $cfg, array $ku, int $time, array $effects, ?int $id, bool $all): void
{
    $pond = $cfg['name'] === 'ground_f';
    $cellar = (bool)$cfg['cellar'];
    $route = (string)$cfg['route'];
    $suffix = (string)$cfg['suffix'];
    $action = $all ? 'water_all' . $suffix : 'water' . $suffix;
    if (!isset($_GET[$route], $_GET[$action])) return;

    csrf_check();
    $skill = $pond ? 'irregate_f' : 'irregate';
    $effect = $skill.'_act';
    $rat = experience_work_exact(5, $effects, $effect, true);
    $nt = 1800;
    // Только аэрация даёт базовые 15 минут. Обе надбавки считаются от 900 секунд.
    $ntt = $pond ? 900 : 0;
    if (isset($effects['hp_act'])) $ntt += 9 * $effects['hp_ps'];
    if (isset($effects['mc_hp_act'])) $ntt += 9 * $effects['mc_hp_ps'];
    if (isset($effects[$effect])) {
        $nt -= $effects[$effect.'_mnp'] * 60;
        $ntt += $effects[$effect.'_m'] * 60;
    }
    $groundId = $all ? null : $id;
    $token = $cfg['prefix'].($all ? '_water_all' : '_water_single');
    $initializer = static function () use ($ku, $token, $cellar, $pond): bool {
        if (!action_token_consume_tx((int)$ku['id'], $token, $_GET['once'] ?? null)) return false;
        if ($cellar) cellar_fill_initial_locked((int)$ku['id']);
        if ($pond) pond_fill_initial_locked((int)$ku['id']);
        return true;
    };
    $work = $pond
        ? manual_pond_water((int)$ku['id'], $groundId, $time, $rat, $nt, $ntt, $initializer, (int)$ku[$skill])
        : manual_water((int)$ku['id'], $cellar, $groundId, $time, $rat, $nt, $ntt, $initializer, (int)$ku[$skill]);
    if (http_response_code() === 409) exit;
    if ($work[0] && (!$pond || !$all || $work[1] != 0)) $_SESSION['rating'] = $work[1];
    header('Location:?' . $route . '&' . passgen());
    exit;
}
