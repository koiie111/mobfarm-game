<?php
declare(strict_types=1);
require_once __DIR__ . '/plant_availability.php';
require_once __DIR__ . '/collective_gos.php';
require_once __DIR__ . '/experience.php';
/**
 * @param array<mixed> $plant
 * @param mixed $rat
 * @return array{bool, mixed, mixed}
 * @param (callable(mixed): void)|null $credit
 */
function worker_field_seat(int $uid, string $table, string $role, int $expectedRole, array $plant, int $price, $rat, int $time, ?callable $credit = null): array
{
    $roles=['gardener'=>['garden_time','last_plant'], 'trofim'=>['trofim_time','last_plant_f']];
    if (!isset($roles[$role]) || !in_array($table,['kolhoz_ground','kolhoz_ground_f'],true)) throw new \InvalidArgumentException('Некорректный работник');
    if ($table==='kolhoz_ground' && !farm_can_plant((int)$plant['id'])) return [false,0,0];
    [$roleTime,$selection]=$roles[$role];
    return db_tx(function () use ($uid,$table,$role,$expectedRole,$plant,$price,$rat,$time,$roleTime,$selection,$credit) {
        $user=db_row("SELECT `$role`, `$roleTime`, `$selection` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE", [$uid]);
        if (!$user || (int)$user[$role]!==$expectedRole || (int)$user[$roleTime]<=$time || (int)$user[$selection] !== (int)$plant['id']) return [false,0,0];
        $grounds=db_all("SELECT `id` FROM `$table` WHERE `id_user` = ? AND `id_plant` = 0 AND `cultivator` = '1' FOR UPDATE", [$uid]);
        $count=count($grounds); if (!$count) return [false,0,0];
        if ($price<0) throw new \RuntimeException('Недопустимая цена посадки');
        $cost=$price*$count;
        if ($cost>0 && !wallet_spend($uid,'money',$cost)) return [false,$cost,0];
        $n=db_exec("UPDATE `$table` SET `id_plant` = ?, `time_soil` = ?, `time_water` = ?, `soil` = '0', `time` = ? WHERE `id_user` = ? AND `id_plant` = 0 AND `cultivator` = '1'", [(int)$plant['id'],$time+$plant['time_soil'],$time+120,$time+$plant['time'],$uid]);
        if ($n!==$count || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось посадить растения работником');
        $total=experience_multiply($rat,$count);
        if ($total!=0) wallet_adjust($uid,'rating',$total);
        if ($credit !== null) $credit($total); else update_mc($total);
        return [true,$cost,$total];
    });
}
/**
 * @param mixed $duration
 * @param mixed $rat
 * @param array<mixed> $soil
 * @return array{bool, mixed, mixed}
 * @param (callable(mixed): void)|null $credit
 */
function worker_field_soil(int $uid, string $table, string $role, int $expectedRole, array $soil, $duration, $rat, int $time, bool $countAgronom, ?callable $credit = null): array
{
    $roles=['gardener'=>['garden_time','last_soil'], 'trofim'=>['trofim_time','last_soil_f']];
    if (!isset($roles[$role]) || !in_array($table,['kolhoz_ground','kolhoz_ground_f'],true)) throw new \InvalidArgumentException('Некорректный работник');
    [$roleTime,$selection]=$roles[$role];
    return db_tx(function () use ($uid,$table,$role,$expectedRole,$soil,$duration,$rat,$time,$countAgronom,$roleTime,$selection,$credit) {
        $user=db_row("SELECT `$role`, `$roleTime`, `$selection` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE", [$uid]);
        if (!$user || (int)$user[$role]!==$expectedRole || (int)$user[$roleTime]<=$time || (int)$user[$selection] !== (int)$soil['id']) return [false,0,0];
        $grounds=db_all("SELECT `id` FROM `$table` WHERE `id_user` = ? AND `soil` = '0' AND `time_soil` <= ? AND `id_plant` != 0 AND `time` > ? FOR UPDATE", [$uid,$time,$time]);
        $count=count($grounds); if (!$count) return [false,0,0];
        $price=(int)$soil['cena']; if ($price<0) throw new \RuntimeException('Недопустимая цена подкормки');
        $cost=$price*$count;
        if ($cost>0 && !wallet_spend($uid,'money',$cost)) return [false,$cost,0];
        $n=db_exec("UPDATE `$table` SET `time` = `time` - ?, `soil` = '1' WHERE `id_user` = ? AND `soil` = '0' AND `time_soil` <= ? AND `id_plant` != 0 AND `time` > ?", [$duration,$uid,$time,$time]);
        if ($n!==$count || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось подкормить растения работником');
        if ($countAgronom) {
            $n=db_exec('UPDATE `kolhoz_user` SET `agronom` = `agronom` + ? WHERE `id` = ?', [$count,$uid]);
            if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось учесть подкормку');
        }
        $total=experience_multiply($rat,$count);
        if ($total!=0) wallet_adjust($uid,'rating',$total);
        if ($credit !== null) $credit($total); else update_mc($total);
        return [true,$cost,$total];
    });
}
/**
 * @param mixed $acceleration
 * @param mixed $interval
 * @param mixed $rat
 * @return array{bool, mixed}
 * @param (callable(mixed): void)|null $credit
 */
function worker_field_water(int $uid, string $table, string $role, int $expectedRole, $rat, $interval, $acceleration, int $time, ?callable $credit = null): array
{
    $roles=['gardener'=>['kolhoz_ground','garden_time'], 'trofim'=>['kolhoz_ground_f','trofim_time']];
    if (!isset($roles[$role]) || $roles[$role][0]!==$table) throw new \InvalidArgumentException('Некорректный работник');
    $roleTime=$roles[$role][1];
    return db_tx(function () use ($uid,$table,$role,$expectedRole,$rat,$interval,$acceleration,$time,$roleTime,$credit) {
        $user=db_row("SELECT `$role`, `$roleTime` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE", [$uid]);
        if (!$user || (int)$user[$role]!==$expectedRole || (int)$user[$roleTime]<=$time) return [false,0];
        $grounds=db_all("SELECT `id` FROM `$table` WHERE `id_user` = ? AND `id_plant` != 0 AND `time_water` <= ? AND `time` > ? AND ((`soil` = '0' AND `time_soil` > ?) OR `soil` = '1') FOR UPDATE", [$uid,$time,$time,$time]);
        $count=count($grounds); if (!$count) return [false,0];
        foreach ($grounds as $ground) {
            $n=db_exec("UPDATE `$table` SET `time_water` = ?, `time` = `time` - ? WHERE `id` = ? AND `id_user` = ?", [$time+$interval,$acceleration,$ground['id'],$uid]);
            if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось полить грядку');
        }
        if ($role==='gardener') {
            $n=db_exec('UPDATE `kolhoz_user` SET `vodoley` = `vodoley` + ? WHERE `id` = ?', [$count,$uid]);
            if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось учесть полив');
        }
        $total=experience_multiply($rat,$count);
        if ($total!=0) wallet_adjust($uid,'rating',$total);
        if ($credit !== null) $credit($total); else update_mc($total);
        return [true,$total];
    });
}
/**
 * @param mixed $rat
 * @return array{bool, mixed}
 * @param (callable(mixed): void)|null $credit
 */
function worker_field_cultivate(int $uid, string $table, string $role, int $expectedRole, $rat, int $time, ?callable $credit = null): array
{
    $roles=['gardener'=>['kolhoz_ground','garden_time'], 'trofim'=>['kolhoz_ground_f','trofim_time']];
    if (!isset($roles[$role]) || $roles[$role][0]!==$table) throw new \InvalidArgumentException('Некорректный работник');
    $roleTime=$roles[$role][1];
    return db_tx(function () use ($uid,$table,$role,$expectedRole,$rat,$time,$roleTime,$credit) {
        $user=db_row("SELECT `$role`, `$roleTime` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE", [$uid]);
        if (!$user || (int)$user[$role]!==$expectedRole || (int)$user[$roleTime]<=$time) return [false,0];
        $grounds=db_all("SELECT `id` FROM `$table` WHERE `id_user` = ? AND `id_plant` = 0 AND `time` <= ? AND `cultivator` = '0' FOR UPDATE", [$uid,$time]);
        $count=count($grounds); if (!$count) return [false,0];
        $n=db_exec("UPDATE `$table` SET `cultivator` = '1' WHERE `id_user` = ? AND `id_plant` = 0 AND `time` <= ? AND `cultivator` = '0'", [$uid,$time]);
        if ($n!==$count || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось вскопать грядки');
        $total=experience_multiply($rat,$count);
        if ($total!=0) wallet_adjust($uid,'rating',$total);
        if ($credit !== null) $credit($total); else update_mc($total);
        return [true,$total];
    });
}
/**
 * @param array<mixed> $bonuses
 * @param array<mixed> $gos
 * @param array<mixed>|null $mc
 * @return array{bool, mixed}
 */
function worker_field_harvest(int $uid, string $table, string $role, int $expectedRole, int $time, array $bonuses, array $gos, ?array $mc): array
{
    $roles=['gardener'=>['kolhoz_ground','kolhoz_plant','garden_time'], 'trofim'=>['kolhoz_ground_f','kolhoz_fish','trofim_time']];
    if (!isset($roles[$role]) || $roles[$role][0]!==$table) throw new \InvalidArgumentException('Некорректный работник');
    [, $plantTable,$roleTime]=$roles[$role];
    return db_tx(function () use ($uid,$table,$role,$expectedRole,$time,$bonuses,$gos,$mc,$plantTable,$roleTime) {
        $user=db_row("SELECT `$role`, `$roleTime` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE", [$uid]);
        if (!$user || (int)$user[$role]!==$expectedRole || (int)$user[$roleTime]<=$time) return [false,0];
        $grounds=db_all("SELECT `id`, `id_plant` FROM `$table` WHERE `id_user` = ? AND `time` <= ? AND `id_plant` != 0 FOR UPDATE", [$uid,$time]);
        if (!$grounds) return [false,0];
        $total=0;
        foreach ($grounds as $ground) {
            $plant=db_row("SELECT `id`, `count`, `time_soil` FROM `$plantTable` WHERE `id` = ?", [(int)$ground['id_plant']]);
            if (!$plant) throw new \RuntimeException('Не найдено растение работника');
            $base=(float)$plant['count'];
            $harvester=isset($bonuses['harvester_act']) ? floor($base/100*$bonuses['harvester_act']) : 0;
            if ($role==='trofim' && isset($bonuses['catchfish_act'])) $harvester=floor($base/100*$bonuses['catchfish_act']);
            $hawk=isset($bonuses['yastreb_act']) ? $base/100*300 : 0;
            $greenhouse=isset($bonuses['greenhouse_act']) ? $base/100*$bonuses['greenhouse_ps'] : 0;
            $hydra=$role==='trofim' && isset($bonuses['hp_act']) ? $base/100*$bonuses['hp_ps'] : 0;
            $count=floor($harvester+$hawk+$base+$greenhouse+$hydra);
            if (!is_finite($count) || $count<0 || $count>=9007199254740992 || $base>=9007199254740992) throw new \RuntimeException('Количество урожая нельзя точно представить');
            $count=(int)$count;
            if ($role==='gardener' && $mc && $plant['id']==($gos['id_plant'] ?? null)) {
                $exp=$plant['time_soil']+($plant['time_soil']*(isset($bonuses['harvester_act'])?$bonuses['harvester_act']/100:0))+($plant['time_soil']*(isset($bonuses['yastreb_act'])?3:0));
                if (($gos['type'] ?? '')==='harvest') $exp*=2;
                collective_gos_lock($uid, (int)$mc['id']);
                $n=db_exec('INSERT INTO `kolhoz_collective_rating_gos` SET `id_user` = ?, `id_collective` = ?, `count` = ?, `time` = ?', [$uid,$mc['id'],$exp,$time]);
                if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось записать урожай колхоза');
            }
            $fish=$role==='trofim' ? " AND `fish` = '1'" : '';
            $row=db_row("SELECT `id` FROM `kolhoz_warehouse` WHERE `id_user` = ? AND `id_plant` = ? AND `arena` = '0'$fish LIMIT 1 FOR UPDATE", [$uid,(int)$plant['id']]);
            if ($row) {
                $n=db_exec("UPDATE `kolhoz_warehouse` SET `shop` = CASE WHEN `count` <= 0 THEN '0' ELSE `shop` END, `count` = `count` + ? WHERE `id` = ?", [$count,$row['id']]);
            } else {
                $extra=$role==='trofim' ? ", `fish` = '1'" : '';
                $n=db_exec("INSERT INTO `kolhoz_warehouse` SET `shop` = '0', `id_plant` = ?, `id_user` = ?, `count` = ?, `arena` = '0'$extra", [(int)$plant['id'],$uid,$count]);
            }
            if ($n<0 || mysqli_warning_count($GLOBALS['db'])!==0 || (!$row && $n!==1) || ($count>0 && $n!==1)) throw new \RuntimeException('Не удалось пополнить склад');
            $n=db_exec("UPDATE `$table` SET `id_plant` = 0, `soil` = '0', `cultivator` = '0' WHERE `id` = ? AND `id_user` = ?", [$ground['id'],$uid]);
            if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось собрать урожай');
            $total+=$count;
            if ($total>=9007199254740992) throw new \RuntimeException('Количество урожая нельзя точно представить');
        }
        if ($role==='gardener' && $total>0) {
            $n=db_exec('UPDATE `kolhoz_user` SET `sadovod` = `sadovod` + ? WHERE `id` = ?', [$total,$uid]);
            if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось учесть урожай');
            wallet_adjust($uid,'rating',experience_universal($total,$bonuses,isset($bonuses['dexp'])));
        }
        return [true,$total];
    });
}
