<?php
declare(strict_types=1);

require_once __DIR__.'/manual_harvest.php';
require_once __DIR__.'/action_token.php';
require_once __DIR__.'/cellar_initialization.php';

/**
 * @param array<string,mixed> $cfg
 * @param array<string,mixed> $ku
 * @param array<string,mixed> $effects
 * @param array<string,mixed> $gos
 * @param array<string,mixed>|null $mc
 */
function bed_harvest(array $cfg, array $ku, int $time, array $effects, array $gos, ?array $mc, bool $all): void
{
    $action = ($all ? 'harvest_all' : 'harvest').$cfg['suffix'];
    if (!isset($_GET[$cfg['route']], $_GET[$action])) return;

    $id = $all ? null : (int)$_GET[$action];
    $uid = (int)$ku['id'];
    if ($cfg['name'] === 'ground' && $id === 0) return;
    if ($all && !$cfg['pond'] && !isset($_GET['once'])) {
        if ((int)$ku['harvester'.$cfg['suffix']] <= 0) return;
        $table = $cfg['table'];
        $column = $cfg['plant_column'];
        if (!db_val("SELECT 1 FROM `$table` WHERE `id_user` = ? AND `time` <= ? AND `$column` != 0 LIMIT 1", [$uid, $time])) return;
    }

    csrf_check();
    $scope = $cfg['prefix'].($all ? '_harvest_all' : '_harvest_single');
    $once = $_GET['once'] ?? null;
    $claim = static function () use ($uid, $cfg, $scope, $once): bool {
        if (!action_token_consume_tx($uid, $scope, $once)) return false;
        if ($cfg['cellar']) cellar_fill_initial_locked($uid);
        return true;
    };
    [$worked, $count] = match ($cfg['name']) {
        'ground' => manual_farm_harvest($uid, $id, $time, $effects, $gos, $mc,
            in_array(random_int(1, $all ? 10 : 40), [1, 5, 20], true), true, $claim),
        'polka2' => manual_cellar_harvest($uid, $id, $time, $effects, $gos, $mc, $claim),
        'ground_f' => manual_pond_harvest($uid, $id, $time, $effects, $claim),
        default => throw new InvalidArgumentException('Неизвестный тип участка'),
    };
    if (http_response_code() === 409) {
        if ($cfg['pond'] || ($cfg['cellar'] && !$all)) return;
        exit;
    }
    if (!$worked && $cfg['cellar'] && $all) {
        echo "<div>Сбор недоступна. <a href='?mycellar'>В погреб</a></div>";
        include_once 'inc/foot.php';
        exit;
    }
    if ($worked) $_SESSION[$cfg['pond'] ? 'fish' : 'harvest'.$cfg['suffix']] = $count;
    header('Location:?'.$cfg['route'].'&'.passgen());
    exit;
}
