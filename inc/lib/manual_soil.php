<?php
declare(strict_types=1);
require_once __DIR__ . '/experience.php';
/**
 * Результат: успех, полная стоимость, опыт, точный недостаток (0 при отсутствии).
 * @param mixed $duration
 * @param mixed $rat
 * @param (callable(): bool)|null $authorize
 * @param array<mixed> $soil
 * @return array{bool, string, mixed, string}
 */
function manual_soil(int $uid, bool $cellar, ?int $groundId, int $time, array $soil, $rat, $duration, ?int $expectedSoiler = null, ?callable $authorize = null): array
{
    $table=$cellar?'kolhoz_polka2':'kolhoz_ground'; $suffix=$cellar?'2':''; $last=$cellar?'last_soil2':'last_soil';
    $failure=[false,'0',0,'0'];
    $result=db_tx(function () use ($uid,$cellar,$groundId,$time,$soil,$rat,$duration,$table,$suffix,$last,$expectedSoiler,$authorize,&$failure) {
        $skill=$cellar?'soiler2':'soiler';
        $fields=$groundId===null ? "`level`, `$skill`, `$last`" : '`level`';
        $user=db_row("SELECT $fields FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE", [$uid]);
        if (!$user) return false;
        // Claim выполняется под блокировкой игрока и откатывается при любом отказе.
        if ($authorize !== null && !$authorize()) return false;
        if (($groundId===null && ((int)$user[$skill]<=0 || ($expectedSoiler!==null && (int)$user[$skill]!==$expectedSoiler) || (int)$user[$last]===0 || (int)$user[$last] !== (int)$soil['id']))) return false;
        $current=db_row("SELECT `id`, `cena`, `rating`, `time`, `level` FROM `kolhoz_soil$suffix` WHERE `id` = ? FOR SHARE", [(int)$soil['id']]);
        if (!$current || (int)$current['level']>(int)$user['level'] || ($cellar && (int)$user['level']<10)) return false;
        // Опыт и ускорение рассчитаны по снимку; актуальная цена применяется под lock.
        foreach (['rating','time'] as $key) if ((string)$current[$key] !== (string)$soil[$key]) return false;
        $filter=$cellar ? ' AND EXISTS (SELECT 1 FROM `kolhoz_plant2` p WHERE p.`id` = `kolhoz_polka2`.`id_plant2`)' : '';
        if ($groundId!==null) $filter .= ' AND `id` = ?';
        $args=[$uid,$time,$time]; if ($groundId!==null) $args[]=$groundId;
        $result=db_run("SELECT `id` FROM `$table` WHERE `id_user` = ? AND `soil$suffix` = '0' AND `time_soil$suffix` <= ? AND `id_plant$suffix` != 0 AND `time` > ?$filter FOR UPDATE", $args);
        if (!($result instanceof \mysqli_result)) throw new \RuntimeException('Не удалось прочитать грядки');
        $grounds=mysqli_fetch_all($result,MYSQLI_ASSOC); $count=count($grounds); if (!$count) return false;
        $price=sale_integer_normalize((string)$current['cena']);
        $cost=sale_integer_multiply($price,(string)$count);
        if (strlen($cost)>59) throw new \RuntimeException('Недопустимая стоимость удобрения');
        if ($cost!=='0' && !wallet_spend($uid,'money',$cost)) {
            $short=(string)db_val('SELECT GREATEST(0, CAST(? AS DECIMAL(65,6)) - `money`) FROM `kolhoz_user` WHERE `id` = ?', [$cost,$uid]);
            $failure=[false,$cost,0,$short];
            return false;
        }
        $n=db_exec("UPDATE `$table` SET `time` = `time` - ?, `soil$suffix` = '1' WHERE `id_user` = ? AND `soil$suffix` = '0' AND `time_soil$suffix` <= ? AND `id_plant$suffix` != 0 AND `time` > ?$filter", array_merge([$duration],$args));
        if ($n!==$count || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось удобрить грядки');
        $selection=$groundId===null ? '' : ", `$last` = ?"; $params=[$count]; if ($groundId!==null) $params[]=(int)$soil['id']; $params[]=$uid;
        $n=db_exec("UPDATE `kolhoz_user` SET `agronom` = `agronom` + ?$selection WHERE `id` = ?", $params);
        if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось учесть удобрение');
        $total=experience_multiply($rat,$count);
        if ($total!=0) wallet_adjust($uid,'rating',$total);
        update_mc($total);
        return [true,$cost,$total,'0'];
    });
    return $result === false ? $failure : $result;
}
