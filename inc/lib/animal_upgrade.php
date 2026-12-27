<?php
declare(strict_types=1);

/** @return array{bool, string} Успех и точная недостающая сумма. */
function animal_upgrade_all(int $uid, string $kind, int $id, ?callable $authorize=null): array
{
    return animal_upgrade($uid,$kind,$id,true,$authorize);
}

/** @return array{bool, string} Успех и точная недостающая сумма. */
function animal_upgrade_one(int $uid, string $kind, int $id, ?callable $authorize=null): array
{
    return animal_upgrade($uid,$kind,$id,false,$authorize);
}

/** @return array{bool, string} */
function animal_upgrade(int $uid, string $kind, int $id, bool $all, ?callable $authorize=null): array
{
    $ground=match ($kind) {
        'pet'=>'kolhoz_petground',
        'tree'=>'kolhoz_treeground',
        default=>throw new InvalidArgumentException('Неизвестный вид улучшения'),
    };
    $short='0';
    $upgraded=db_tx(static function () use ($uid,$id,$ground,$all,$authorize,&$short): bool {
        // Как у покупки: сначала игрок, затем принадлежащее ему место.
        if (!db_row('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$uid])) return false;
        if ($authorize !== null && !$authorize()) return false;
        $place=db_row("SELECT `level` FROM `$ground` WHERE `id` = ? AND `id_user` = ? AND `id_pet` != 0 AND `level` < 20 FOR UPDATE",[$id,$uid]);
        if (!$place) return false;
        $level=(int)$place['level'];
        if ($level<0) throw new RuntimeException('Недопустимый уровень места');
        $target=$all ? 20 : $level+1;
        $total=0;
        for ($next=$level+1;$next<=$target;$next++) $total+=$next*1000;
        if (!wallet_spend($uid,'money',$total)) {
            $short=(string)db_val('SELECT GREATEST(0, CAST(? AS DECIMAL(65,6)) - `money`) FROM `kolhoz_user` WHERE `id` = ?',[$total,$uid]);
            return false;
        }
        if (db_exec("UPDATE `$ground` SET `level` = ? WHERE `id` = ? AND `id_user` = ? AND `id_pet` != 0 AND `level` = ?",[$target,$id,$uid,$level])!==1) {
            throw new RuntimeException('Не удалось улучшить место');
        }
        return true;
    });
    return [$upgraded,$short];
}
