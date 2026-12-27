<?php
declare(strict_types=1);

require_once __DIR__ . '/action_token.php';

/** Покупка или сброс значка вместе с одноразовым подтверждением. */
function icon_change(int $uid, ?int $icon, mixed $token): string
{
    if ($uid <= 0 || ($icon !== null && ($icon < 1 || $icon > 35))) return 'invalid';
    $outcome = 'unavailable';
    $success = db_tx(static function () use ($uid, $icon, $token, &$outcome): bool {
        $player = db_row('SELECT `id`, `level` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if ($player === null) return false;
        if ($icon !== null && (int)$player['level'] < 15) {
            $outcome = 'level';
            return false;
        }
        $scope = $icon === null ? 'icon_clean' : 'icon_buy_'.$icon;
        if (!action_token_consume_tx($uid, $scope, $token)) {
            $outcome = 'token';
            return false;
        }
        $price = $icon === null ? 1 : 1000;
        if (!wallet_spend($uid, 'rubies', $price)) {
            $outcome = 'funds';
            return false;
        }
        // Нулевое количество изменённых строк допустимо при повторной покупке с новым токеном.
        if (db_exec('UPDATE `kolhoz_user` SET `iconka` = ? WHERE `id` = ?', [$icon ?? 0, $uid]) < 0) {
            throw new RuntimeException('Не удалось изменить значок');
        }
        return true;
    });
    return $success ? 'ok' : $outcome;
}
