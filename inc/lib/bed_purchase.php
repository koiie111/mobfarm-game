<?php
declare(strict_types=1);

require_once __DIR__.'/bed_confirm.php';
require_once __DIR__.'/manual_ground_purchase.php';

/**
 * @param array<string,mixed> $cfg
 * @param array<mixed> $ku
 */
function bed_purchase(array $cfg, array &$ku): void
{
    $uid = (int)$ku['id'];
    [$scope, $displayLimit] = match ($cfg['name']) {
        'ground' => ['farm_buy_ground', 40],
        'polka2' => ['cellar_buy_shelf', 40],
        'ground_f' => ['pond_new_ground', 45],
        default => throw new InvalidArgumentException('Неизвестный тип участка'),
    };
    $confirmed = isset($_GET['ok']);
    $checkLimit = $cfg['pond'] ? !$confirmed : !isset($_GET['once']) || (!$confirmed && !$cfg['cellar']);
    if ($checkLimit) {
        $table = $cfg['table'];
        if ((int)db_val("SELECT COUNT(*) FROM `$table` WHERE `id_user` = ?", [$uid]) >= $displayLimit) return;
    }
    if (!$confirmed) {
        bed_confirm($cfg, $uid, $cfg['cellar'] ? 'new_polka2' : 'new_ground', $scope, true);
        return;
    }

    csrf_check();
    $once = $_GET['once'] ?? null;
    [$bought, $cost, $short] = manual_ground_purchase($uid, $cfg['prefix'], static function () use ($uid, $scope, $once, $cfg): bool {
        if (!action_token_consume_tx($uid, $scope, $once)) return false;
        if ($cfg['cellar']) cellar_fill_initial_locked($uid);
        if ($cfg['pond']) pond_fill_initial_locked($uid);
        return true;
    });
    if (http_response_code() === 409) {
        if ($cfg['pond']) return;
        exit;
    }
    if (!$bought && $cfg['pond']) {
        if ($short) {
            wallet_refresh($ku);
            no_rubies(max(0, $cost - $ku['rubies']));
        }
        return;
    }
    if ($short) $_SESSION['no_rubies'] = max(0, $cost - $ku['rubies']);
    if (!$bought && $cfg['cellar']) {
        echo '<div>'.($short ? 'Недостаточно рубинов.' : 'Покупка недоступна.')." <a href='?mycellar'>В погреб</a></div>";
        include_once 'inc/foot.php';
        exit;
    }
    header('Location:?'.$cfg['route'].($cfg['cellar'] ? '&'.passgen() : ''));
    if (!$cfg['pond']) exit;
}
