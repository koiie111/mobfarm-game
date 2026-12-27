<?php
declare(strict_types=1);
function pet_economy_action(int $uid, string $action, int $time, ?string $name = null, ?callable $claim = null): bool
{
    $cost = $action === 'name' ? 1000 : 5000;
    if (!in_array($action, ['name','corm','water'], true)) throw new \InvalidArgumentException('Неизвестное действие питомца');
    return db_tx(function () use ($uid, $action, $time, $name, $cost, $claim) {
        $user=db_row('SELECT `rubies` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if (!$user || ($claim !== null && !$claim())) return false;
        if ((int)db_val('SELECT CAST(? AS DECIMAL(65,6)) > CAST(? AS DECIMAL(65,6))', [$user['rubies'],$cost]) !== 1) return false;
        $pet=db_row('SELECT `id`, `time_corm`, `time_water` FROM `Grey_Pet` WHERE `id_user` = ? ORDER BY `id` LIMIT 1 FOR UPDATE', [$uid]);
        if (!$pet) return false;
        if ($action !== 'name' && (int)$pet['time_'.$action] >= $time) return false;
        if (!wallet_spend($uid, 'rubies', $cost)) return false;
        if ($action === 'name') {
            $n=db_exec('UPDATE `Grey_Pet` SET `name` = ? WHERE `id` = ? AND `id_user` = ?', [$name,(int)$pet['id'],$uid]);
        } else {
            $column=$action === 'corm' ? 'time_corm' : 'time_water';
            $reward=$action === 'corm' ? 200 : 100;
            $n=db_exec("UPDATE `Grey_Pet` SET `$column` = ?, `rating` = `rating` + ? WHERE `id` = ? AND `id_user` = ?", [$time+3600,$reward,(int)$pet['id'],$uid]);
        }
        if ($n < 0 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось изменить питомца');
        return true;
    });
}
