<?php
declare(strict_types=1);

require_once __DIR__.'/bed_confirm.php';
require_once __DIR__.'/manual_clean.php';

/**
 * @param array<string,mixed> $cfg
 * @param array<mixed> $ku
 */
function bed_clean(array $cfg, array &$ku, int $time): void
{
    $uid = (int)$ku['id'];
    $scope = $cfg['prefix'].'_clean_';
    if (!isset($_GET['ok'])) {
        bed_confirm($cfg, $uid, $cfg['cellar'] ? 'clean_polks' : 'clean_grounds', $scope.(int)$ku['count_cp'], false);
        return;
    }
    csrf_check();
    $once = $_GET['once'] ?? null;
    [$cleaned, $cost] = manual_clean($uid, $cfg, $time, static function (int $count) use ($uid, $scope, $once, $cfg): bool {
        if (!action_token_consume_tx($uid, $scope.$count, $once)) return false;
        if ($cfg['cellar']) cellar_fill_initial_locked($uid);
        return true;
    });
    if (http_response_code() === 409) {
        if ($cfg['pond']) return;
        exit;
    }
    if ($cleaned) {
        $_SESSION['cp'] = 1;
    } else {
        wallet_refresh($ku);
        $_SESSION['no_rubies'] = max(0, $cost - $ku['rubies']);
        if ($cfg['pond']) {
            echo "<div>Очистка недоступна. <a href='?f_myfarm'>В пруды</a></div>";
            return;
        }
        if ($cfg['cellar']) {
            echo "<div>Очистка недоступна. <a href='?mycellar'>В погреб</a></div>";
            include_once 'inc/foot.php';
            exit;
        }
    }
    header('Location:?'.$cfg['route']);
    exit;
}
