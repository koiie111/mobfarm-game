<?php
declare(strict_types=1);

require_once __DIR__ . '/experience.php';
require_once __DIR__ . '/manual_cultivate.php';

/**
 * @param array<string, mixed> $cfg
 * @param array<string, mixed> $ku
 * @param array<string, mixed> $effects
 */
function bed_cultivator(array $cfg, array $ku, int $time, array $effects, ?int $id, bool $all): void
{
    $pond = $cfg['name'] === 'ground_f';
    $cellar = (bool)$cfg['cellar'];
    $route = (string)$cfg['route'];
    $suffix = (string)$cfg['suffix'];
    $action = 'cultivator' . ($all ? '_all' : '') . $suffix;
    if (!isset($_GET[$route], $_GET[$action])) return;
    if (!$all && !$cellar && !$pond && (int)$_GET[$action] === 0) return;
    if ($all && !$pond && !isset($_GET['once'])) {
        $skill = $cellar ? 'cultivator2' : 'cultivator';
        $plant = (string)$cfg['plant_column'];
        $cultivatorColumn = $cellar ? 'cultivator2' : 'cultivator';
        $available = db_val("SELECT COUNT(*) FROM `{$cfg['table']}` WHERE `id_user` = ? AND `$plant` = 0 AND `time` <= ? AND `$cultivatorColumn` = '0'", [(int)$ku['id'], $time]);
        if ((int)$available === 0 || (int)($ku[$skill] ?? 0) <= 0) return;
    }

    csrf_check();
    $effect = $effects[$pond ? 'cultivator_f_act' : 'cultivator'.$suffix.'_act'] ?? 0;
    $bee = isset($effects[$cellar ? 'shmel2_act' : 'shmel_act']) ? 2 : 1;
    $bonus = $pond ? experience_multiply($effect, $bee) : (float)$effect * $bee;
    $rat = experience_universal(1, $effects, isset($effects['dexp']), [$bonus]);
    $groundId = $all ? null : $id;
    $token = $cfg['prefix'] . ($all ? '_cultivate_all' : '_cultivate_single');
    $once = $_GET['once'] ?? null;
    $authorize = static function () use ($ku, $token, $once, $cellar): bool {
        if (!action_token_consume_tx((int)$ku['id'], $token, $once)) return false;
        if ($cellar) cellar_fill_initial_locked((int)$ku['id']);
        return true;
    };
    $worked = manual_cultivate((int)$ku['id'], $cellar, $groundId, $time, $rat, $authorize, $pond);
    if (http_response_code() === 409) {
        if (($cellar && !$all) || $pond) return;
        exit;
    }
    if (!$worked[0] && $cellar && $all) {
        echo "<div>Очистка недоступна. <a href='?mycellar'>В погреб</a></div>";
        include_once 'inc/foot.php';
        exit;
    }
    if ($worked[0] && (!$pond || !$all || $worked[1] != 0)) $_SESSION['rating'] = $worked[1];
    header('Location:?' . $route . '&' . passgen());
    exit;
}
