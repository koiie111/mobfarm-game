<?php
declare(strict_types=1);
require_once __DIR__.'/action_token.php';
require_once __DIR__.'/cellar_initialization.php';

/** Выбор удобрения и начальные полки откатываются вместе с claim. */
function soil_choose(int $uid, bool $cellar, int $soilId, bool $bulk, mixed $token): bool
{
    $suffix=$cellar?'2':''; $domain=$cellar?'cellar':'farm';
    return db_tx(static function () use ($uid,$cellar,$soilId,$bulk,$token,$suffix,$domain): bool {
        $user=db_row("SELECT `level`, `soiler$suffix` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE",[$uid]);
        if (!$user || !action_token_consume_tx($uid,$domain.($bulk?'_soil_choose':'_soil_change'),$token)) return false;
        if (($cellar && (int)$user['level']<10) || ($bulk && (int)$user['soiler'.$suffix]<=0)) return false;
        if (!db_row("SELECT `id` FROM `kolhoz_soil$suffix` WHERE `id` = ? AND `level` <= ? FOR SHARE",[$soilId,(int)$user['level']])) return false;
        if ($cellar) cellar_fill_initial_locked($uid);
        if (db_exec("UPDATE `kolhoz_user` SET `last_soil$suffix` = ? WHERE `id` = ?",[$soilId,$uid])<0
            || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось выбрать удобрение');
        return true;
    });
}
