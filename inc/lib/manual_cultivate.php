<?php
declare(strict_types=1);
require_once __DIR__ . '/experience.php';
/**
 * @param mixed $rat
 * @param (callable(): bool)|null $authorize
 * @return array{bool, mixed}
 */
function manual_cultivate(int $uid, bool $cellar, ?int $groundId, int $time, $rat, ?callable $authorize=null, bool $pond=false): array
{
    $table=$pond ? 'kolhoz_ground_f' : ($cellar ? 'kolhoz_polka2' : 'kolhoz_ground');
    $suffix=$cellar ? '2' : '';
    $skill=$pond ? 'cultivator_f' : 'cultivator'.$suffix;
    $result=db_tx(function () use ($uid,$groundId,$time,$rat,$table,$suffix,$skill,$authorize,$pond) {
        $user=db_row("SELECT `$skill` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE", [$uid]);
        if (!$user) return false;
        if ($authorize !== null && !$authorize()) return false;
        if ($groundId===null && (int)$user[$skill]<=0) return false;
        $filter=$groundId===null ? '' : ' AND `id` = ?'; $args=[$uid,$time]; if ($groundId!==null) $args[]=$groundId;
        $n=db_exec("UPDATE `$table` SET `cultivator$suffix` = '1' WHERE `id_user` = ? AND `id_plant$suffix` = 0 AND `time` <= ? AND `cultivator$suffix` = '0'$filter", $args);
        if ($n<0 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось вскопать грядки');
        if ($n===0) return false;
        $total=experience_multiply($rat,$n);
        if ($total!=0) wallet_adjust($uid,'rating',$total);
        if (!$pond || $groundId!==null || $total!=0) update_mc($total);
        return [true,$total];
    });
    return $result === false ? [false,0] : $result;
}
