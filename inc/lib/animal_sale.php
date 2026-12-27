<?php
declare(strict_types=1);

/** Продажа одного объекта либо всего набора с общей блокировкой и проверкой действия. */
function animal_sale(int $uid, string $kind, ?int $id, ?callable $authorize=null): bool
{
    [$ground,$catalog]=match ($kind) {
        'pet'=>['kolhoz_petground','kolhoz_pet'],
        'tree'=>['kolhoz_treeground','kolhoz_tree'],
        default=>throw new InvalidArgumentException('Неизвестный вид продажи'),
    };
    return db_tx(static function () use ($uid,$kind,$id,$ground,$catalog,$authorize): bool {
        if (!db_row('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$uid])) return false;
        if ($authorize!==null && !$authorize()) return false;
        $filter=$id===null?'':' AND g.`id` = ?';
        $params=$id===null?[$uid]:[$uid,$id];
        $places=db_all("SELECT g.`id`, p.`cena` FROM `$ground` g JOIN `$catalog` p ON p.`id` = g.`id_pet` WHERE g.`id_user` = ? AND g.`id_pet` > 0$filter FOR UPDATE",$params);
        if (!$places) return false;
        $sum=array_sum(array_column($places,'cena'));
        if (!is_finite((float)$sum) || $sum>=9007199254740992) throw new RuntimeException('Стоимость продажи нельзя точно представить');
        $amount=intdiv((int)$sum,2);
        if ($kind==='pet' && $amount<=0) return false;
        $ids=array_column($places,'id');
        $changed=db_exec("UPDATE `$ground` SET `id_pet` = 0 WHERE `id_user` = ? AND `id` IN (".implode(',',array_fill(0,count($ids),'?')).") AND `id_pet` > 0",[$uid,...$ids]);
        if ($changed!==count($ids) || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось продать объекты');
        if ($amount>0) wallet_add($uid,'money',$amount);
        return true;
    });
}

/** Стоимость одиночной продажи с тем же порогом, что и у обработчика. */
function animal_sale_preview(string $price): ?int
{
    if (!preg_match('/\A\d+\z/D', $price)) return null;
    $price=ltrim($price,'0') ?: '0';
    $limit='9007199254740992';
    if (strlen($price)>strlen($limit) || (strlen($price)===strlen($limit) && strcmp($price,$limit)>=0)) return null;
    return intdiv((int)$price,2);
}
