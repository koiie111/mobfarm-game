<?php
declare(strict_types=1);
/** Сохраняет конвейер и применяет денежный эффект действующего ветряка. */
function tree_income_multiplier(float $multiplier, int $windmillUntil, int $time): float
{
    return $multiplier * ($windmillUntil > $time ? 4 : 1);
}

/**
 * @param array<mixed>|null $collective
 * @param mixed $multiplier
 * @param (callable(): bool)|null $authorize
 */
function collect_tree_income(int $uid, ?int $groundId, int $time, $multiplier, ?array $collective, ?callable $authorize=null): bool
{
    return db_tx(function () use ($uid,$groundId,$time,$multiplier,$collective,$authorize) {
        $user=db_row('SELECT `vetriak_time` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if ($user === null || ($authorize !== null && !$authorize())) return false;
        $multiplier=tree_income_multiplier((float)$multiplier, (int)$user['vetriak_time'], $time);
        $where=$groundId===null ? '' : ' AND g.`id` = ?';
        $params=$groundId===null ? [$uid] : [$uid,$groundId];
        // Цена должна оставаться актуальной до commit. Другие игроки могут читать её одновременно.
        $result=db_run('SELECT g.`id`, g.`time_money2`, p.`money` FROM `kolhoz_treeground` g JOIN `kolhoz_tree` p ON p.`id` = g.`id_pet` WHERE g.`id_user` = ? AND g.`id_pet` != 0 AND g.`time_money2` >= 14400'.$where.' ORDER BY g.`id` FOR UPDATE OF g FOR SHARE OF p', $params);
        if (!($result instanceof \mysqli_result)) throw new \RuntimeException('Не удалось прочитать доход садов');
        $money=0; $count=0; $groundIds=[];
        while ($ground=db_fetch_assoc($result)) {
            $periods=intdiv((int)$ground['time_money2'],14400);
            $money+=$multiplier*$ground['money']*$periods;
            if (!is_finite((float)$money) || abs($money)>=9007199254740992) throw new \RuntimeException('Недопустимый диапазон дохода садов');
            $groundIds[]=(int)$ground['id'];
            $count++;
        }
        if ($count===0 && ($groundId!==null || $authorize!==null)) return false;
        if ($count>0) {
            $last=$groundId===null ? ', `last_rf` = ?' : '';
            $args=$groundId===null ? [$time,$time,$uid] : [$time,$uid];
            $placeholders=implode(',', array_fill(0, $count, '?'));
            $n=db_exec('UPDATE `kolhoz_treeground` SET `time_money` = ?, `time_money2` = MOD(`time_money2`, 14400)'.$last.' WHERE `id_user` = ? AND `id` IN ('.$placeholders.')', array_merge($args,$groundIds));
            if ($n!==$count || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось сохранить доход сада');
        }
        $tax=$collective !== null && $collective['nalog']>0 ? (int)floor(($money/100)*$collective['nalog']) : 0;
        if ($money>0 || ($groundId!==null && $money<0)) {
            wallet_adjust($uid,'money',$money-$tax);
            if ($tax>0) ct_wallet_add((int)$collective['id'],'money',$tax);
        }
        $n=db_exec('UPDATE `kolhoz_user` SET `umoney` = ROUND(CAST(? AS DECIMAL(65,6)),0) WHERE `id` = ?', [$money,$uid]);
        if ($n<0 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось сохранить итог дохода');
        if ($groundId!==null && $tax>0) {
            $n=db_exec("INSERT INTO `kolhoz_collective_cash` (`id_user`,`id_collective`,`count`,`type`,`time`) VALUES (?, ?, ?, 'money', ?)", [$uid,(int)$collective['id'],$tax,$time]);
            if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось записать налог');
        }
        return true;
    });
}
