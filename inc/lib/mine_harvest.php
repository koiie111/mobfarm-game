<?php
declare(strict_types=1);
// Расчёт исходной формулы в PHP допустим только там, где целый результат представим точно.
function mine_harvest_count(string $base, float $count): int
{
    $value=wallet_decimal_string($base);
    $integer=explode('.',ltrim($value,'-'))[0];
    $limit='9007199254740992';
    if (str_starts_with($value,'-') || strlen($integer)>strlen($limit) || (strlen($integer)===strlen($limit) && strcmp($integer,$limit)>=0) || !is_finite($count) || $count<0 || $count>=9007199254740992) {
        throw new \RuntimeException('Количество добычи нельзя точно представить');
    }
    return (int)$count;
}
function mine_storage_credit(int $uid, int $plantId, int $count): void
{
    $result=db_run("SELECT `id` FROM `kolhoz_storage` WHERE `id_user` = ? AND `id_plant2` = ? AND `arena` = '0' ORDER BY `id` LIMIT 1 FOR UPDATE", [$uid,$plantId]);
    if (!($result instanceof mysqli_result)) throw new \RuntimeException('Не удалось прочитать склад шахты');
    $row=db_fetch_assoc($result);
    if ($row) {
        if ($count>0) {
            $max=str_repeat('9',65);
            $n=db_exec('UPDATE `kolhoz_storage` SET `count` = `count` + CAST(? AS DECIMAL(65,0)) WHERE `id` = ? AND `count` <= CAST(? AS DECIMAL(65,0)) - CAST(? AS DECIMAL(65,0))', [$count,(int)$row['id'],$max,$count]);
            if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось пополнить склад шахты');
            if ($plantId===7) {
                $n=db_exec('UPDATE `kolhoz_user` SET `cvest5` = `cvest5` + CAST(? AS DECIMAL(65,0)) WHERE `id` = ? AND `cvest5` <= CAST(? AS DECIMAL(65,0)) - CAST(? AS DECIMAL(65,0))', [$count,$uid,$max,$count]);
                if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось учесть добычу');
            }
        }
    } else {
        $n=db_exec("INSERT INTO `kolhoz_storage` SET `id_plant2` = ?, `id_user` = ?, `count` = ?, `arena` = '0'", [$plantId,$uid,$count]);
        if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось создать склад шахты');
    }
}
