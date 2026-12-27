<?php
declare(strict_types=1);
require_once __DIR__ . '/collective_gos.php';
/**
 * @param array<mixed> $bonuses
 * @param array<mixed> $gos
 * @param array<mixed>|null $mc
 * @param (callable(): bool)|null $authorize
 * @return array{bool, mixed}
 */
function manual_farm_harvest(int $uid, ?int $groundId, int $time, array $bonuses, array $gos, ?array $mc, bool $diamond, bool $requireHarvester=true, ?callable $authorize=null): array
{
    $result=db_tx(function () use ($uid,$groundId,$time,$bonuses,$gos,$mc,$diamond,$requireHarvester,$authorize) {
        $user=db_row('SELECT * FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if (!$user) return false;
        if ($authorize !== null && !$authorize()) return false;
        if ($groundId===null && $requireHarvester && (int)$user['harvester']<=0) return false;
        $filter=$groundId===null ? '' : ' AND `id` = ?';
        $params=[$uid,$time]; if ($groundId!==null) $params[]=$groundId;
        $grounds=db_all("SELECT `id`, `id_plant` FROM `kolhoz_ground` WHERE `id_user` = ? AND `time` <= ? AND `id_plant` != 0$filter FOR UPDATE", $params);
        if (!$grounds) return false;
        $plantIds=array_values(array_unique(array_map(static fn($ground) => (int)$ground['id_plant'], $grounds)));
        $placeholders=implode(',', array_fill(0, count($plantIds), '?'));
        $plants=[];
        foreach (db_all("SELECT `id`, `count`, `time_soil` FROM `kolhoz_plant` WHERE `id` IN ($placeholders)", $plantIds) as $plant) $plants[(int)$plant['id']]=$plant;
        $total=0; $harvest=[]; $collectiveRows=[];
        foreach ($grounds as $ground) {
            $plant=$plants[(int)$ground['id_plant']] ?? null;
            if (!$plant) throw new \RuntimeException('Не найдено растение');
            $base=(float)$plant['count'];
            $extra=isset($bonuses['harvester_act']) ? floor($base/100*$bonuses['harvester_act']) : 0;
            $hawk=isset($bonuses['yastreb_act']) ? $base/100*300 : 0;
            $greenhouse=isset($bonuses['greenhouse_act']) ? $base/100*$bonuses['greenhouse_ps'] : 0;
            $count=floor($base+$extra+$hawk+$greenhouse);
            $collective=$mc && $plant['id']==($gos['id_plant'] ?? null);
            if ($collective) {
                $exp=$plant['time_soil']+($plant['time_soil']*(isset($bonuses['harvester_act'])?$bonuses['harvester_act']/100:0))+($plant['time_soil']*(isset($bonuses['yastreb_act'])?3:0));
                if (($gos['type'] ?? '')==='harvest') $exp*=2;
                $collectiveRows[]=[$uid,$mc['id'],$exp,$time];
                if ($groundId!==null && ($gos['type'] ?? '')==='harvest') $count*=2;
            }
            if (!is_finite($count) || $count<0 || $base>=9007199254740992 || $count>=9007199254740992) throw new \RuntimeException('Количество урожая нельзя точно представить');
            $count=(int)$count;
            $plantId=(int)$plant['id'];
            $harvest[$plantId]=($harvest[$plantId] ?? 0)+$count;
            $total+=$count;
            if ($total>=9007199254740992) throw new \RuntimeException('Количество урожая нельзя точно представить');
        }
        if ($collectiveRows) {
            collective_gos_lock($uid, (int)$mc['id']);
            $values=implode(',', array_fill(0, count($collectiveRows), '(?, ?, ?, ?)'));
            $n=db_exec("INSERT INTO `kolhoz_collective_rating_gos` (`id_user`, `id_collective`, `count`, `time`) VALUES $values", array_merge(...$collectiveRows));
            if ($n!==count($collectiveRows) || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось записать урожай колхоза');
        }
        foreach ($harvest as $plantId=>$count) {
            $row=db_row("SELECT `id` FROM `kolhoz_warehouse` WHERE `id_user` = ? AND `id_plant` = ? AND `arena` = '0' LIMIT 1 FOR UPDATE", [$uid,$plantId]);
            if ($row) $n=db_exec("UPDATE `kolhoz_warehouse` SET `shop` = CASE WHEN `count` <= 0 THEN '0' ELSE `shop` END, `count` = `count` + ? WHERE `id` = ?", [$count,$row['id']]);
            else $n=db_exec("INSERT INTO `kolhoz_warehouse` SET `shop` = '0', `id_plant` = ?, `id_user` = ?, `count` = ?, `arena` = '0'", [$plantId,$uid,$count]);
            if ($n<0 || mysqli_warning_count($GLOBALS['db'])!==0 || (!$row && $n!==1) || ($count>0 && $n!==1)) throw new \RuntimeException('Не удалось пополнить склад');
        }
        $groundIds=array_map(static fn($ground) => (int)$ground['id'], $grounds);
        $placeholders=implode(',', array_fill(0, count($groundIds), '?'));
        $n=db_exec("UPDATE `kolhoz_ground` SET `id_plant` = 0, `soil` = '0', `cultivator` = '0' WHERE `id_user` = ? AND `id` IN ($placeholders)", array_merge([$uid],$groundIds));
        if ($n!==count($groundIds) || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось собрать урожай');
        if ($total>0) {
            $n=db_exec('UPDATE `kolhoz_user` SET `sadovod` = `sadovod` + ? WHERE `id` = ?', [$total,$uid]);
            if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось учесть урожай');
        }
        if ($diamond) wallet_add($uid,'almaz',1);
        return [true,$total];
    });
    return $result === false ? [false,0] : $result;
}
/**
 * @param array<mixed> $bonuses
 * @param (callable(): bool)|null $authorize
 * @return array{bool, mixed}
 */
function manual_pond_harvest(int $uid, ?int $groundId, int $time, array $bonuses, ?callable $authorize=null): array
{
    $result=db_tx(function () use ($uid,$groundId,$time,$bonuses,$authorize) {
        $user=db_row('SELECT * FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if (!$user) return false;
        if ($authorize !== null && !$authorize()) return false;
        if ($groundId===null && (int)$user['harvester_f']<=0) return false;
        $filter=$groundId===null ? '' : ' AND `id` = ?';
        $params=[$uid,$time]; if ($groundId!==null) $params[]=$groundId;
        $grounds=db_all("SELECT `id`, `id_plant` FROM `kolhoz_ground_f` WHERE `id_user` = ? AND `time` <= ? AND `id_plant` != 0$filter FOR UPDATE", $params);
        if (!$grounds) return false;
        $total=0;
        foreach ($grounds as $ground) {
            $plant=db_row('SELECT * FROM `kolhoz_fish` WHERE `id` = ?', [(int)$ground['id_plant']]);
            if (!$plant) throw new \RuntimeException('Не найден вид рыбы');
            $base=(float)$plant['count'];
            $extra=isset($bonuses['harvester_f_act']) ? floor($base/100*$bonuses['harvester_f_act']) : 0;
            $hawk=isset($bonuses['yastreb_act']) ? $base/100*300 : 0;
            $greenhouse=isset($bonuses['greenhouse_act']) ? $base/100*$bonuses['greenhouse_ps'] : 0;
            $count=floor($base+$extra+$hawk+$greenhouse);
            if (!is_finite($count) || $count<0 || $base>=9007199254740992 || $count>=9007199254740992) throw new \RuntimeException('Количество рыбы нельзя точно представить');
            $count=(int)$count;
            $row=db_row("SELECT `id` FROM `kolhoz_warehouse` WHERE `id_user` = ? AND `id_plant` = ? AND `arena` = '0' AND `fish` = '1' LIMIT 1 FOR UPDATE", [$uid,$plant['id']]);
            if ($row) $n=db_exec("UPDATE `kolhoz_warehouse` SET `shop` = CASE WHEN `count` <= 0 THEN '0' ELSE `shop` END, `count` = `count` + ? WHERE `id` = ?", [$count,$row['id']]);
            else $n=db_exec("INSERT INTO `kolhoz_warehouse` SET `shop` = '0', `id_plant` = ?, `id_user` = ?, `count` = ?, `arena` = '0', `fish` = '1'", [$plant['id'],$uid,$count]);
            if ($n<0 || mysqli_warning_count($GLOBALS['db'])!==0 || (!$row && $n!==1) || ($count>0 && $n!==1)) throw new \RuntimeException('Не удалось пополнить склад');
            $n=db_exec("UPDATE `kolhoz_ground_f` SET `id_plant` = 0, `soil` = '0', `cultivator` = '0' WHERE `id` = ? AND `id_user` = ?", [$ground['id'],$uid]);
            if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось выловить рыбу');
            $total+=$count;
            if ($total>=9007199254740992) throw new \RuntimeException('Количество рыбы нельзя точно представить');
        }
        return [true,$total];
    });
    return $result === false ? [false,0] : $result;
}
/**
 * @param array<mixed> $bonuses
 * @param array<mixed> $gos
 * @param array<mixed>|null $mc
 * @param (callable(): bool)|null $authorize
 * @return array{bool, mixed}
 */
function manual_cellar_harvest(int $uid, ?int $groundId, int $time, array $bonuses, array $gos, ?array $mc, ?callable $authorize=null): array
{
    $result=db_tx(function () use ($uid,$groundId,$time,$bonuses,$gos,$mc,$authorize) {
        $user=db_row('SELECT * FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if (!$user) return false;
        if ($authorize !== null && !$authorize()) return false;
        if ($groundId===null && (int)$user['harvester2']<=0) return false;
        $filter=$groundId===null ? '' : ' AND `id` = ?';
        $params=[$uid,$time]; if ($groundId!==null) $params[]=$groundId;
        $grounds=db_all("SELECT `id`, `id_plant2` FROM `kolhoz_polka2` WHERE `id_user` = ? AND `time` <= ? AND `id_plant2` != 0$filter FOR UPDATE", $params);
        if (!$grounds) return false;
        $total=0;
        foreach ($grounds as $ground) {
            $plant=db_row('SELECT * FROM `kolhoz_plant2` WHERE `id` = ?', [(int)$ground['id_plant2']]);
            if (!$plant) throw new \RuntimeException('Не найдено растение');
            $base=(float)$plant['count'];
            $extra=isset($bonuses['harvester2_act']) ? floor($base/100*$bonuses['harvester2_act']) : 0;
            $hawk=isset($bonuses['yastreb2_act']) ? $base/100*300 : 0;
            $greenhouse=isset($bonuses['greenhouse_act']) ? $base/100*$bonuses['greenhouse_ps'] : 0;
            $count=floor($base+$extra+$hawk+$greenhouse);
            $collective=$mc && $plant['id']==($gos['id_plant2'] ?? null);
            if ($collective) {
                $exp=$plant['time_soil2']+($plant['time_soil2']*(isset($bonuses['harvester2_act'])?$bonuses['harvester2_act']/100:0))+($plant['time_soil2']*(isset($bonuses['yastreb2_act'])?3:0));
                if (($gos['type'] ?? '')==='harvest2') $exp*=2;
                collective_gos_lock($uid, (int)$mc['id']);
                $n=db_exec('INSERT INTO `kolhoz_collective_rating_gos` SET `id_user` = ?, `id_collective` = ?, `count` = ?, `time` = ?', [$uid,$mc['id'],$exp,$time]);
                if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось записать урожай колхоза');
                if ($groundId!==null && ($gos['type'] ?? '')==='harvest2') $count*=2;
            }
            if (!is_finite($count) || $count<0 || $base>=9007199254740992 || $count>=9007199254740992) throw new \RuntimeException('Количество урожая нельзя точно представить');
            $count=(int)$count;
            $row=db_row("SELECT `id` FROM `kolhoz_market` WHERE `id_user` = ? AND `id_plant2` = ? AND `arena` = '0' LIMIT 1 FOR UPDATE", [$uid,$plant['id']]);
            if ($row) $n=db_exec("UPDATE `kolhoz_market` SET `count` = `count` + ? WHERE `id` = ?", [$count,$row['id']]);
            else $n=db_exec("INSERT INTO `kolhoz_market` SET `id_plant2` = ?, `id_user` = ?, `count` = ?, `arena` = '0'", [$plant['id'],$uid,$count]);
            if ($n<0 || mysqli_warning_count($GLOBALS['db'])!==0 || (!$row && $n!==1) || ($count>0 && $n!==1)) throw new \RuntimeException('Не удалось пополнить склад');
            $n=db_exec("UPDATE `kolhoz_polka2` SET `id_plant2` = 0, `soil2` = '0', `cultivator2` = '0' WHERE `id` = ? AND `id_user` = ?", [$ground['id'],$uid]);
            if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось собрать урожай');
            $total+=$count;
            if ($total>=9007199254740992) throw new \RuntimeException('Количество урожая нельзя точно представить');
        }
        if ($total>0) {
            $n=db_exec('UPDATE `kolhoz_user` SET `sadovod` = `sadovod` + ? WHERE `id` = ?', [$total,$uid]);
            if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось учесть урожай');
        }
        return [true,$total];
    });
    return $result === false ? [false,0] : $result;
}
