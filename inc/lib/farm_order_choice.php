<?php
declare(strict_types=1);
require_once __DIR__ . '/plant_availability.php';
require_once __DIR__.'/action_token.php';

/** Выбирает растение показанного активного госзаказа для участника колхоза. */
function farm_order_choose(int $uid, int $orderId, mixed $token): bool
{
    return db_tx(static function () use ($uid,$orderId,$token): bool {
        $user=db_row('SELECT `level` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$uid]);
        if (!$user || !action_token_consume_tx($uid,'farm_gos:'.$orderId,$token)) return false;
        $membership=db_row('SELECT `id_collective` FROM `kolhoz_collective_user` WHERE `id_user` = ? LIMIT 1',[$uid]);
        if (!$membership) return false;
        $ctid=(int)$membership['id_collective'];
        if (!db_row('SELECT `id` FROM `kolhoz_collective` WHERE `id` = ? FOR UPDATE',[$ctid]) ||
            !db_row('SELECT `id` FROM `kolhoz_collective_user` WHERE `id_user` = ? AND `id_collective` = ? LIMIT 1 FOR UPDATE',[$uid,$ctid])) return false;
        $order=db_row("SELECT `id`,`id_plant` FROM `kolhoz_collective_gos` WHERE `active` = '1' ORDER BY `time` DESC LIMIT 1 FOR UPDATE");
        if (!$order || (int)$order['id']!==$orderId || !farm_can_plant((int)$order['id_plant'])) return false;
        $plant=db_row('SELECT `id` FROM `kolhoz_plant` WHERE `id` = ? AND `level` <= ? FOR SHARE',[(int)$order['id_plant'],(int)$user['level']]);
        if (!$plant) return false;
        if (db_exec('UPDATE `kolhoz_user` SET `last_plant` = ? WHERE `id` = ?',[(int)$plant['id'],$uid])<0 || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось выбрать растение госзаказа');
        return true;
    });
}
