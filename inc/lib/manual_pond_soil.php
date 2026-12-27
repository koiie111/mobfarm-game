<?php
declare(strict_types=1);
require_once __DIR__ . '/experience.php';

/**
 * Подкормка одного или всех доступных прудов в общей транзакции.
 * @param array<mixed> $soil
 * @param mixed $rat
 * @param mixed $duration
 * @param (callable(): bool)|null $authorize
 * @return array{bool, string, mixed, string}
 */
function manual_pond_soil(int $uid, ?int $groundId, int $time, array $soil, $rat, $duration, ?int $expectedSoiler = null, ?callable $authorize = null): array
{
    $failure=[false,'0',0,'0'];
    $result=db_tx(function () use ($uid,$groundId,$time,$soil,$rat,$duration,$expectedSoiler,$authorize,&$failure) {
        $user=db_row('SELECT `level`, `soiler_f`, `last_soil_f` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if (!$user || ($authorize!==null && !$authorize())) return false;
        if ((int)$user['level']<30) return false;
        if ($groundId===null && ((int)$user['soiler_f']<=0 || ($expectedSoiler!==null && (int)$user['soiler_f']!==$expectedSoiler) || (int)$user['last_soil_f']!==(int)$soil['id'])) return false;
        $current=db_row('SELECT `id`, `cena`, `level`, `rating`, `time` FROM `kolhoz_korm` WHERE `id` = ? FOR SHARE', [(int)$soil['id']]);
        if (!$current || (int)$current['level']>(int)$user['level']) return false;
        // Бонусы рассчитаны до транзакции: смена основы опыта/времени отменяет действие.
        foreach (['rating','time'] as $key) if ((string)$current[$key] !== (string)$soil[$key]) return false;
        $filter=$groundId===null ? '' : ' AND `id` = ?';
        $params=[$uid,$time,$time]; if ($groundId!==null) $params[]=$groundId;
        $grounds=db_all("SELECT `id` FROM `kolhoz_ground_f` WHERE `id_user` = ? AND `soil` = '0' AND `time_soil` <= ? AND `id_plant` != 0 AND `time` > ?$filter FOR UPDATE", $params);
        $count=count($grounds); if (!$count) return false;
        $cost=sale_integer_multiply(sale_integer_normalize((string)$current['cena']),(string)$count);
        if (strlen($cost)>59) throw new RuntimeException('Недопустимая стоимость подкормки');
        if ($cost!=='0' && !wallet_spend($uid,'money',$cost)) {
            $short=(string)db_val('SELECT GREATEST(0, CAST(? AS DECIMAL(65,6)) - `money`) FROM `kolhoz_user` WHERE `id` = ?', [$cost,$uid]);
            $failure=[false,$cost,0,$short];
            return false;
        }
        $n=db_exec("UPDATE `kolhoz_ground_f` SET `time` = `time` - ?, `soil` = '1' WHERE `id_user` = ? AND `soil` = '0' AND `time_soil` <= ? AND `id_plant` != 0 AND `time` > ?$filter", array_merge([$duration],$params));
        if ($n!==$count || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось подкормить пруды');
        if ($groundId!==null) {
            db_exec('UPDATE `kolhoz_user` SET `last_soil_f` = ? WHERE `id` = ?', [(int)$soil['id'],$uid]);
            if (mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось сохранить выбор корма');
        }
        $total=experience_multiply($rat,$count);
        if ($total!=0) wallet_adjust($uid,'rating',$total);
        update_mc($total);
        return [true,$cost,$total,'0'];
    });
    return $result===false ? $failure : $result;
}
