<?php
declare(strict_types=1);

// При покупке через HTTP блокируются игрок, колхоз и членство, затем площадки.
// Касса и площадки меняются в одной транзакции.
/** @param callable(): bool|null $claim */
function helicopter_purchase(int $ctid, int $type, bool $exchange = false, ?int $actor = null, ?callable $claim = null): string
{
    $models = [
        1 => [5000, 500, 250],
        2 => [5000, 500, 250],
        3 => [10000, 1000, 500],
        4 => [25000, 3000, 2500],
    ];
    if (!isset($models[$type]) || ($exchange && $type !== 4)) {
        throw new InvalidArgumentException('Неизвестный вертолёт');
    }
    [$price, $mechanization, $fuel] = $models[$type];
    if ($exchange) {
        $price = 5000;
    }
    $reason = 'error';
    $result = db_tx(function () use ($ctid, $type, $exchange, $price, $mechanization, $fuel, $actor, $claim, &$reason) {
        if ($actor !== null && ($actor <= 0 || db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$actor]) === null)) return false;
        $collective = db_row('SELECT `id`, `rubies` FROM `kolhoz_collective` WHERE `id` = ? FOR UPDATE', [$ctid]);
        if ($collective === null) {
            return false;
        }
        if ($actor !== null && db_val("SELECT `id` FROM `kolhoz_collective_user` WHERE `id_user` = ? AND `id_collective` = ? AND `status` = '1' LIMIT 1 FOR UPDATE", [$actor,$ctid]) === null) return false;
        if ($claim !== null && !$claim()) return false;
        if ((int)$collective['rubies'] < $price) {
            $reason = 'money';
            return false;
        }
        $places = [];
        foreach ($exchange ? [1, 2, 3] : [0] as $oldType) {
            $place = db_row('SELECT `id` FROM `kolhoz_collective_heli` WHERE `id_collective` = ? AND `heli` = ? LIMIT 1 FOR UPDATE', [$ctid, $oldType]);
            if ($place === null) {
                $reason = $exchange ? 'missing' : 'place';
                return false;
            }
            $places[] = (int)$place['id'];
        }
        if (!ct_wallet_spend($ctid, 'rubies', $price)) {
            $reason = 'money';
            return false;
        }
        if (db_exec('UPDATE `kolhoz_collective` SET `tehnika` = `tehnika` + ? WHERE `id` = ?', [$mechanization, $ctid]) !== 1
            || db_exec('UPDATE `kolhoz_collective_heli` SET `heli` = ?, `gaz` = ? WHERE `id` = ? AND `id_collective` = ?', [$type, $fuel, $places[0], $ctid]) !== 1) {
            return false;
        }
        foreach (array_slice($places, 1) as $id) {
            if (db_exec("UPDATE `kolhoz_collective_heli` SET `heli` = '0' WHERE `id` = ? AND `id_collective` = ?", [$id, $ctid]) !== 1) {
                return false;
            }
        }
        return true;
    });
    // ct_wallet_spend обновляет снимок до возможного отката транзакции.
    ct_wallet_sync_snapshot($ctid, 'rubies');
    return $result === true ? 'ok' : $reason;
}
