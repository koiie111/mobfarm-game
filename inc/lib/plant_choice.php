<?php
declare(strict_types=1);
require_once __DIR__ . '/plant_availability.php';
require_once __DIR__.'/action_token.php';
require_once __DIR__.'/cellar_initialization.php';

/** Выбор семян или рецепта с проверкой актуального уровня и одноразового действия. */
function plant_choose(int $uid, bool $cellar, int $selected, mixed $token): bool
{
    $suffix=$cellar?'2':''; $scope=$cellar?'cellar_plant_change':'farm_plant_change';
    return db_tx(static function () use ($uid,$cellar,$selected,$token,$suffix,$scope): bool {
        $user=db_row('SELECT `level` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$uid]);
        if (!$user || !action_token_consume_tx($uid,$scope,$token)) return false;
        if (!$cellar && !farm_can_plant($selected)) return false;
        if ($cellar && (int)$user['level']<10) return false;
        if (!db_row("SELECT `id` FROM `kolhoz_plant$suffix` WHERE `id` = ? AND `level` <= ? FOR SHARE",[$selected,(int)$user['level']])) return false;
        if ($cellar) cellar_fill_initial_locked($uid);
        if (db_exec("UPDATE `kolhoz_user` SET `last_plant$suffix` = ? WHERE `id` = ?",[$selected,$uid])<0 || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось выбрать растение');
        return true;
    });
}
