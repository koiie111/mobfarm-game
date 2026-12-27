<?php
declare(strict_types=1);
require_once __DIR__ . '/experience.php';
/**
 * @param mixed $acceleration
 * @param mixed $interval
 * @param mixed $rat
 * @param (callable(): bool)|null $authorize
 * @return array{bool, mixed}
 */
function manual_water(int $uid, bool $cellar, ?int $groundId, int $time, $rat, $interval, $acceleration, ?callable $authorize=null, ?int $expectedIrregate=null): array
{
    return manual_water_apply($uid,$cellar?'cellar':'farm',$groundId,$time,$rat,$interval,$acceleration,$authorize,$expectedIrregate);
}

/**
 * Общий контракт полива: права, набор, claim, счётчик и опыт в одной транзакции.
 * @param mixed $rat
 * @param mixed $interval
 * @param mixed $acceleration
 * @param (callable(): bool)|null $authorize
 * @return array{bool, mixed}
 */
function manual_water_apply(int $uid, string $domain, ?int $groundId, int $time, $rat, $interval, $acceleration, ?callable $authorize, ?int $expectedIrregate): array
{
    [$table,$suffix,$skill,$minimumLevel,$counter]=match ($domain) {
        'farm'=>['kolhoz_ground','','irregate',0,'vodoley'],
        'cellar'=>['kolhoz_polka2','2','irregate',10,'cook_mas'],
        'pond'=>['kolhoz_ground_f','','irregate_f',30,null],
        default=>throw new InvalidArgumentException('Неизвестный раздел полива'),
    };
    $result=db_tx(function () use ($uid,$groundId,$time,$rat,$interval,$acceleration,$table,$suffix,$skill,$minimumLevel,$counter,$expectedIrregate,$authorize) {
        $user=db_row("SELECT `id`, `level`, `$skill` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE", [$uid]);
        if (!$user) return false;
        if ($authorize !== null && !$authorize()) return false;
        if ((int)$user['level']<$minimumLevel) return false;
        // Бонусы вычислены вызывающим по снимку: смена техники отменяет действие.
        if ($expectedIrregate!==null && (int)$user[$skill]!==$expectedIrregate) return false;
        if ($groundId===null && (int)$user[$skill]<=0) return false;
        $filter=$groundId===null ? '' : ' AND `id` = ?'; $args=[$uid,$time,$time,$time]; if ($groundId!==null) $args[]=$groundId;
        $where="`id_user` = ? AND `id_plant$suffix` != 0 AND `time_water$suffix` <= ? AND `time` > ? AND ((`soil$suffix` = '0' AND `time_soil$suffix` > ?) OR `soil$suffix` = '1')$filter";
        $grounds=db_all("SELECT `id` FROM `$table` WHERE $where FOR UPDATE", $args);
        $count=count($grounds); if (!$count) return false;
        $n=db_exec("UPDATE `$table` SET `time_water$suffix` = ?, `time` = `time` - ? WHERE $where", array_merge([$time+$interval,$acceleration],$args));
        if ($n!==$count || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось полить места');
        if ($groundId===null && $counter!==null) {
            $n=db_exec("UPDATE `kolhoz_user` SET `$counter` = `$counter` + ? WHERE `id` = ?", [$count,$uid]);
            if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось учесть полив');
        }
        $total=experience_multiply($rat,$count);
        if ($total!=0) wallet_adjust($uid,'rating',$total);
        if ($counter!==null || $groundId!==null || $total!=0) update_mc($total);
        return [true,$total];
    });
    return $result === false ? [false,0] : $result;
}
