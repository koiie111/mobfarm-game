<?php
declare(strict_types=1);
require_once __DIR__ . '/experience.php';
/**
 * @return mixed
 * @param array<mixed> $effects
 * @param mixed $rat
 */
function manual_tree_food_rating($rat, array $effects, bool $all)
{
    $technique = (float)($effects['fooder_act2'] ?? 0);
    if (isset($effects['shmel_act'])) $technique *= 2;
    $percentages = [
        isset($effects['sc_act']) ? 100 : 0,
        isset($effects['vtr_act']) ? 300 : 0,
        isset($effects['drakon_act']) ? 300 : 0,
        $technique,
        isset($effects['school_act']) ? 100 : 0,
        isset($effects['vet_act']) ? (float)($all ? ($effects['ydob_ps_r'] ?? 0) : ($effects['vet_ps_r'] ?? 0)) : 0,
        isset($effects['lib_act']) ? 50 : 0,
    ];
    return experience_compose_exact($rat === null || $rat === '' ? '0' : $rat, $percentages, isset($effects['dexp']));
}
/**
 * @param array<mixed> $effects
 * @return array{mixed, bool}
 */
function manual_tree_food(int $uid, ?int $groundId, ?int $stockId, int $time, array $effects, ?bool &$didFeed=null): array
{
    return db_tx(function () use ($uid,$groundId,$stockId,$time,$effects,&$didFeed) {
        $didFeed=false;
        $user=db_row('SELECT * FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if (!$user || ($groundId===null && (int)$user['fooder']<0)) return [0,false];
        $params=[$uid]; $filter=''; if ($groundId!==null) { $filter=' AND `id` = ?'; $params[]=$groundId; }
        $grounds=db_run("SELECT * FROM `kolhoz_treeground` WHERE `id_user` = ? AND `id_pet` != 0$filter ORDER BY `id` FOR UPDATE", $params);
        if (!($grounds instanceof \mysqli_result)) throw new \RuntimeException('Не удалось прочитать загоны');
        $total='0'; $short=false; $fed=0;
        while ($post=db_fetch_assoc($grounds)) {
            $max=$time+$post['level']*14400;
            $pet=db_row('SELECT `rating` FROM `kolhoz_tree` WHERE `id` = ?', [(int)$post['id_pet']]);
            if (!$pet) throw new \RuntimeException('Не найдено дерево');
            for ($k=0;$k<($groundId===null?20:1);$k++) {
                if ($max-$post['time']<14400) continue;
                $args=[$uid]; $stockFilter=' AND `count` >= 3';
                if ($stockId!==null) { $stockFilter=' AND `id` = ? AND `count` >= 3'; $args[]=$stockId; }
                $result=db_run("SELECT `id` FROM `kolhoz_warehouse` WHERE `id_user` = ?$stockFilter ORDER BY `id` LIMIT 1 FOR UPDATE", $args);
                if (!($result instanceof \mysqli_result)) throw new \RuntimeException('Не удалось прочитать корм');
                $wh=db_fetch_assoc($result);
                if (!$wh) { $short=true; break 2; }
                $next=$post['time']<=$time ? $time+14400 : $post['time']+14400;
                if ($next>$max) $next=$max;
                $n=db_exec('UPDATE `kolhoz_treeground` SET `time` = ? WHERE `id` = ? AND `id_user` = ? AND `time` = ?', [$next,$post['id'],$uid,$post['time']]);
                if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось накормить загон');
                $n=db_exec('UPDATE `kolhoz_warehouse` SET `count` = `count` - 3 WHERE `id` = ? AND `id_user` = ? AND `count` >= 3', [$wh['id'],$uid]);
                if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось списать корм');
                {
                    $n=db_exec('UPDATE `kolhoz_user` SET `udob` = `udob` + 1 WHERE `id` = ?', [$uid]);
                    if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось учесть кормление');
                }
                $fed++;
                $didFeed=true;
                $total=experience_add($total, manual_tree_food_rating($pet['rating'],$effects,$groundId===null));
                $post['time']=$next;
            }
        }
        if ($total!=0) wallet_adjust($uid,'rating',$total);
        if ($fed>0 || $groundId===null) update_mc($total);
        return [$total,$short];
    });
}
