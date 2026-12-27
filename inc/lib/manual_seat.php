<?php
declare(strict_types=1);
require_once __DIR__ . '/plant_availability.php';
require_once __DIR__ . '/experience.php';
/**
 * @param array<mixed> $plant
 * @param mixed $price
 * @param mixed $rat
 * @param mixed $readyAt
 * @param (callable(): bool)|null $authorize
 * @return array{bool, bool}
 */
function manual_seat(int $uid, bool $cellar, int $groundId, int $time, array $plant, $price, $rat, $readyAt, ?callable $authorize=null): array
{
    $table=$cellar?'kolhoz_polka2':'kolhoz_ground'; $suffix=$cellar?'2':''; $currency=$cellar?'rubies':'money'; $last=$cellar?'last_plant2':'last_plant';
    $failure=[false,false];
    $result=db_tx(function () use ($uid,$cellar,$groundId,$time,$plant,$price,$rat,$readyAt,$table,$suffix,$currency,$last,$authorize,&$failure) {
        $user=db_row('SELECT `level` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if (!$user || ($authorize !== null && !$authorize())) return false;
        if (!$cellar && !farm_can_plant((int)$plant['id'])) return false;
        $current=db_row("SELECT * FROM `kolhoz_plant$suffix` WHERE `id` = ?", [(int)$plant['id']]);
        if (!$current || (int)$current['level']>(int)$user['level']) return false;
        foreach (['cena','rating','time','time_soil'.$suffix] as $key) if ((string)$current[$key] !== (string)$plant[$key]) return false;
        $ground=db_row("SELECT `id` FROM `$table` WHERE `id` = ? AND `id_user` = ? AND `id_plant$suffix` = 0 AND `cultivator$suffix` = '1' FOR UPDATE", [$groundId,$uid]);
        if (!$ground) return false;
        if (!is_numeric($price) || !is_finite((float)$price) || $price<0 || $price>=9007199254740992) throw new \RuntimeException('Недопустимая стоимость посадки');
        $cost=(int)$price;
        if ($cost>0 && !wallet_spend($uid,$currency,$cost)) { $failure=[false,true]; return false; }
        $n=db_exec("UPDATE `$table` SET `id_plant$suffix` = ?, `time_soil$suffix` = ?, `time_water$suffix` = ?, `soil$suffix` = '0', `time` = ? WHERE `id` = ? AND `id_user` = ? AND `id_plant$suffix` = 0 AND `cultivator$suffix` = '1'", [(int)$plant['id'],$time+$plant['time_soil'.$suffix],$time+120,$readyAt,$groundId,$uid]);
        if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось посадить растение');
        if ($rat!=0) wallet_adjust($uid,'rating',$rat);
        $day=$cellar ? '' : ', `day_rating` = `day_rating` + ?'; $params=[(int)$plant['id']]; if (!$cellar) $params[]=$rat; $params[]=$uid;
        $n=db_exec("UPDATE `kolhoz_user` SET `$last` = ?$day WHERE `id` = ?", $params);
        if ($n<0 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось учесть посадку');
        update_mc($rat);
        return [true,false];
    });
    return $result === false ? $failure : $result;
}
/**
 * Массовая посадка погреба и прудов: цена и права проверяются после player lock.
 * @param array<mixed> $plant
 * @param mixed $rat
 * @param (callable(): bool)|null $authorize
 * @return array{bool, string, mixed, string}
 */
function manual_bulk_seat_all(int $uid, bool $cellar, int $time, array $plant, int $expectedSeeder, int $discount, $rat, ?callable $authorize = null): array
{
    $table=$cellar?'kolhoz_polka2':'kolhoz_ground_f'; $suffix=$cellar?'2':'';
    $catalog=$cellar?'kolhoz_plant2':'kolhoz_fish'; $currency=$cellar?'rubies':'money';
    $last=$cellar?'last_plant2':'last_plant_f'; $seeder=$cellar?'seeder2':'seeder_f';
    $failure=[false,'0',0,'0'];
    $result=db_tx(function () use ($uid,$cellar,$time,$plant,$expectedSeeder,$discount,$rat,$authorize,$table,$suffix,$catalog,$currency,$last,$seeder,&$failure) {
        $user=db_row("SELECT `level`, `$last`, `$seeder` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE", [$uid]);
        if (!$user || ($authorize !== null && !$authorize())) return false;
        if ((int)$user['level']<($cellar?10:30) || (int)$user[$seeder]<=0 || (int)$user[$seeder]!==$expectedSeeder || (int)$user[$last]!==(int)$plant['id']) return false;
        $current=db_row("SELECT `id`, `level`, `cena`, `rating`, `time`, `time_soil$suffix` FROM `$catalog` WHERE `id` = ? FOR SHARE", [(int)$plant['id']]);
        if (!$current || (int)$current['level']>(int)$user['level']) return false;
        // Сроки и опыт относятся к снимку бонусов; новую цену можно принять сразу.
        foreach (['rating','time','time_soil'.$suffix] as $key) if ((string)$current[$key] !== (string)$plant[$key]) return false;
        if ($discount<0 || $discount>100) throw new \RuntimeException('Недопустимая скидка посадки');
        $price=sale_floor_ratio((string)$current['cena'],(string)(100-$discount),'100');
        $grounds=db_all("SELECT `id` FROM `$table` WHERE `id_user` = ? AND `id_plant$suffix` = 0 AND `cultivator$suffix` = '1' FOR UPDATE", [$uid]);
        $count=count($grounds);
        if (!$count) return false;
        $cost=sale_integer_multiply($price,(string)$count);
        if (strlen($cost)>59) throw new \RuntimeException('Недопустимая стоимость посадки');
        if ($cost!=='0' && !wallet_spend($uid,$currency,$cost)) {
            $short=(string)db_val("SELECT GREATEST(0, CAST(? AS DECIMAL(65,6)) - `$currency`) FROM `kolhoz_user` WHERE `id` = ?", [$cost,$uid]);
            $failure=[false,$cost,0,$short];
            return false;
        }
        $n=db_exec("UPDATE `$table` SET `id_plant$suffix` = ?, `time_soil$suffix` = ?, `time_water$suffix` = ?, `soil$suffix` = '0', `time` = ? WHERE `id_user` = ? AND `id_plant$suffix` = 0 AND `cultivator$suffix` = '1'", [(int)$plant['id'],$time+$plant['time_soil'.$suffix],$time+120,$plant['time']+$time,$uid]);
        if ($n!==$count || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось выполнить массовую посадку');
        $total=experience_multiply($rat,$count);
        if ($total!=0) wallet_adjust($uid,'rating',$total);
        update_mc($total);
        return [true,$cost,$total,'0'];
    });
    return $result === false ? $failure : $result;
}
