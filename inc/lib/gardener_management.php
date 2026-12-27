<?php
declare(strict_types=1);
require_once __DIR__ . '/plant_availability.php';

/** Старая ссылка не должна увольнять только что нанятого или продлённого работника. */
function gardener_dismiss(int $uid, int $expectedWorker, int $expectedUntil): bool
{
    return db_tx(static function () use ($uid,$expectedWorker,$expectedUntil): bool {
        $user=db_row('SELECT `gardener`, `garden_time` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$uid]);
        if (!$user || (int)$user['gardener'] !== $expectedWorker || (int)$user['garden_time'] !== $expectedUntil || $expectedWorker <= 0) return false;
        $n=db_exec('UPDATE `kolhoz_user` SET `gardener` = 0, `garden_time` = 0 WHERE `id` = ?',[$uid]);
        if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось уволить садовника');
        return true;
    });
}

/** @return array<string,string> Операции, для которых сейчас не хватает монет. */
function gardener_blocked_actions(int $uid, int $now): array
{
    $user=db_row('SELECT `gardener`, `garden_time`, `money`, `last_plant`, `last_soil`, `seeder` FROM `kolhoz_user` WHERE `id` = ?',[$uid]);
    if (!$user || !in_array((int)$user['gardener'], [2, 3], true) || (int)$user['garden_time'] <= $now) return [];
    $result=[];
    $shortage=static function (int $cost, string $money): ?string {
        if ($cost <= 0) return null;
        $value=db_val('SELECT GREATEST(CAST(? AS DECIMAL(65,6)) - CAST(? AS DECIMAL(65,6)), 0)',[(string)$cost,$money]);
        if ($value===null || (float)$value<=0) return null;
        $value=(string)$value;
        return str_contains($value,'.') ? rtrim(rtrim($value,'0'),'.') : $value;
    };
    $seedCount=(int)db_val("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = ? AND `id_plant` = 0 AND `cultivator` = '1'",[$uid]);
    if ($seedCount > 0 && farm_can_plant((int)$user['last_plant'])) {
        $plant=db_row('SELECT `cena` FROM `kolhoz_plant` WHERE `id` = ?',[(int)$user['last_plant']]);
        $seeder=(int)$user['seeder'];
        if ($plant && $seeder>=0 && $seeder<=12) {
            $discount=$seeder<=10 ? $seeder*5 : 50;
            $price=(int)floor((float)$plant['cena']-((float)$plant['cena']/100)*$discount);
            if ($price>0 && $seedCount<=intdiv(PHP_INT_MAX,$price)) {
                $missing=$shortage($price*$seedCount,(string)$user['money']);
                if ($missing!==null) $result['Посадка']=$missing;
            }
        }
    }
    if ((int)$user['gardener']===3 && (int)$user['last_soil']>0) {
        $soilCount=(int)db_val("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = ? AND `soil` = '0' AND `time_soil` <= ? AND `id_plant` != 0 AND `time` > ?",[$uid,$now,$now]);
        $soil=db_row('SELECT `cena` FROM `kolhoz_soil` WHERE `id` = ?',[(int)$user['last_soil']]);
        $price=(int)($soil['cena'] ?? 0);
        if ($soilCount>0 && $price>0 && $soilCount<=intdiv(PHP_INT_MAX,$price)) {
            $missing=$shortage($price*$soilCount,(string)$user['money']);
            if ($missing!==null) $result['Удобрение']=$missing;
        }
    }
    return $result;
}
