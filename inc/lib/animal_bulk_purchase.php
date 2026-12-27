<?php
declare(strict_types=1);

/** @return array{bool, string} Успех и точная недостающая сумма (ноль при ином отказе). */
function animal_bulk_purchase(int $uid, string $kind, int $selected, int $time, ?callable $authorize=null): array
{
    return animal_purchase($uid,$kind,$selected,$time,null,$authorize);
}

/** @return array{bool, string} */
function animal_single_purchase(int $uid, string $kind, int $selected, int $time, int $id, ?callable $authorize=null): array
{
    return animal_purchase($uid,$kind,$selected,$time,$id,$authorize);
}

/** @return array{bool, string} */
function animal_purchase(int $uid, string $kind, int $selected, int $time, ?int $id, ?callable $authorize=null): array
{
    [$catalog,$ground,$minimum]=match ($kind) {
        'pet'=>['kolhoz_pet','kolhoz_petground',10],
        'tree'=>['kolhoz_tree','kolhoz_treeground',20],
        default=>throw new InvalidArgumentException('Неизвестный вид покупки'),
    };
    $short='0';
    $bought=db_tx(static function () use ($uid,$selected,$time,$catalog,$ground,$minimum,$id,$authorize,&$short): bool {
        // Тот же порядок блокировок, что у одиночной покупки и покупки нового места.
        $user=db_row('SELECT `level` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$uid]);
        if (!$user || ($authorize!==null && !$authorize())) return false;
        if ((int)$user['level']<$minimum) return false;
        $pet=db_row("SELECT `id`,`level`,`cena` FROM `$catalog` WHERE `id` = ? FOR SHARE",[$selected]);
        if (!$pet || (int)$pet['level']>(int)$user['level']) return false;
        $filter=$id===null ? '' : ' AND `id` = ?';
        $params=$id===null ? [$uid] : [$uid,$id];
        $places=db_all("SELECT `id` FROM `$ground` WHERE `id_user` = ? AND `id_pet` = 0$filter FOR UPDATE",$params);
        $count=count($places);
        if ($count===0) return false;
        // Цена справочника целая; переполнение не должно превращать сумму во float.
        $price=filter_var($pet['cena'],FILTER_VALIDATE_INT);
        if ($price===false || $price<0 || $price>intdiv(PHP_INT_MAX,$count)) throw new RuntimeException('Недопустимая цена покупки');
        $total=$price*$count;
        if ($total>0 && !wallet_spend($uid,'money',$total)) {
            $short=(string)db_val('SELECT GREATEST(0, CAST(? AS DECIMAL(65,6)) - `money`) FROM `kolhoz_user` WHERE `id` = ?',[$total,$uid]);
            return false;
        }
        $changed=db_exec("UPDATE `$ground` SET `id_pet` = ?, `time_money` = ?, `time_money2` = 0, `last_rf` = ? WHERE `id_user` = ? AND `id_pet` = 0$filter",[$selected,$time,$time,...$params]);
        if ($changed!==$count) throw new RuntimeException('Не удалось купить весь набор');
        return true;
    });
    return [$bought,$short];
}
