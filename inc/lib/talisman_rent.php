<?php
declare(strict_types=1);

function talisman_rent(int $uid, int $now, ?callable $authorize = null): bool
{
    return db_tx(static function () use ($uid, $now, $authorize): bool {
        $user=db_row('SELECT `double_res` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if (!$user) return false;
        if ($authorize !== null && !$authorize()) return false;
        if (!wallet_spend($uid, 'zkl', 1)) return false;
        $expires=max($now, (int)$user['double_res'])+3*24*3600;
        $changed=db_exec('UPDATE `kolhoz_user` SET `double_res` = ? WHERE `id` = ?', [$expires,$uid]);
        if ($changed !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new RuntimeException('Не удалось продлить талисман');
        return true;
    });
}
