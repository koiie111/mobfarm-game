<?php
declare(strict_types=1);
require_once __DIR__.'/action_token.php';
require_once __DIR__.'/pond_initialization.php';

/** Выбор корма и добор мест откатываются вместе с claim при отказе. */
function pond_soil_choose(int $uid, int $soilId, bool $bulk, mixed $token): bool
{
    return db_tx(static function () use ($uid,$soilId,$bulk,$token): bool {
        $user=db_row('SELECT `level`, `soiler_f` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if (!$user || !action_token_consume_tx($uid,$bulk?'pond_soil_choose':'pond_soil_change',$token)) return false;
        if ((int)$user['level']<30 || ($bulk && (int)$user['soiler_f']<=0)) return false;
        if (!db_row('SELECT `id` FROM `kolhoz_korm` WHERE `id` = ? AND `level` <= ? FOR SHARE', [$soilId,(int)$user['level']])) return false;
        pond_fill_initial_locked($uid);
        if (db_exec('UPDATE `kolhoz_user` SET `last_soil_f` = ? WHERE `id` = ?', [$soilId,$uid])<0
            || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось выбрать корм');
        return true;
    });
}
